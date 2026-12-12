<?php

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $roomType = RoomType::create([
        'type_name' => 'Invoice Test Room',
        'base_price' => 60,
    ]);

    $this->room = Room::create([
        'room_number' => 'INV-101',
        'room_type_id' => $roomType->id,
        'status' => 'occupied',
    ]);

    $tenant = Tenant::create([
        'full_name' => 'សុខ ដារ៉ា',
        'phone' => '099876543',
    ]);

    $this->contract = Contract::create([
        'tenant_id' => $tenant->id,
        'room_id' => $this->room->id,
        'start_date' => '2026-11-01',
        'deposit_amount' => 60,
        'agreed_rent' => 50,
        'status' => 'active',
    ]);

    $this->baseline = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-01',
        'old_electric' => 10,
        'new_electric' => 10,
        'old_water' => 5,
        'new_water' => 5,
    ]);
});

test('active contract meter readings create an accurately itemized invoice', function () {
    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertSee('data-electric="10.00"', false)
        ->assertSee('data-water="5.00"', false);

    $response = $this->post(route('invoices.store'), [
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'new_electric' => 20,
        'new_water' => 8,
        'electric_rate' => 0.25,
        'water_rate' => 0.50,
        'extra_fee' => 2.75,
    ]);

    $invoice = Invoice::firstOrFail();
    $response->assertRedirect(route('invoices.show', $invoice));
    expect((float) $invoice->total_amount)->toBe(56.75)
        ->and((float) $invoice->room_rent)->toBe(50.0)
        ->and((float) $invoice->electric_cost)->toBe(2.5)
        ->and((float) $invoice->water_cost)->toBe(1.5)
        ->and((float) $invoice->extra_fee)->toBe(2.75)
        ->and($invoice->payment_status)->toBe('unpaid');

    $this->assertDatabaseHas('meter_readings', [
        'contract_id' => $this->contract->id,
        'old_electric' => 10,
        'new_electric' => 20,
        'old_water' => 5,
        'new_water' => 8,
    ]);
    expect(MeterReading::where('contract_id', $this->contract->id)->latest('id')->firstOrFail()->reading_date->toDateString())
        ->toBe('2026-11-30');
});

test('a same-day check-in baseline can be billed immediately and the next invoice uses its latest reading', function () {
    $today = now()->toDateString();
    $room = Room::create([
        'room_number' => 'INV-102',
        'room_type_id' => $this->room->room_type_id,
        'status' => 'available',
    ]);

    $this->post(route('contracts.store'), [
        'full_name' => 'Same Day Invoice Tenant',
        'phone' => '0991234567',
        'national_id' => 'INV-SAME-DAY-001',
        'room_id' => $room->id,
        'start_date' => $today,
        'deposit_amount' => 60,
        'agreed_rent' => 50,
        'occupants_count' => 1,
        'initial_electric' => 10,
        'initial_water' => 5,
    ])->assertRedirect();

    $contract = Contract::query()->where('room_id', $room->id)->firstOrFail();
    $baseline = MeterReading::query()->where('contract_id', $contract->id)->firstOrFail();

    expect($baseline->reading_date->toDateString())->toBe($today);
    expect(Schema::hasIndex('meter_readings', ['contract_id']))->toBeTrue()
        ->and(Schema::hasIndex('meter_readings', 'meter_readings_contract_id_reading_date_unique', 'unique'))->toBeFalse();

    $this->post(route('invoices.store'), [
        'contract_id' => $contract->id,
        'reading_date' => $today,
        'new_electric' => 15,
        'new_water' => 7,
    ])->assertRedirect();

    $sameDayInvoiceReading = MeterReading::query()
        ->where('contract_id', $contract->id)
        ->whereDate('reading_date', $today)
        ->orderByDesc('reading_date')
        ->orderByDesc('id')
        ->firstOrFail();

    expect(MeterReading::query()->where('contract_id', $contract->id)->whereDate('reading_date', $today)->count())->toBe(2)
        ->and((float) $sameDayInvoiceReading->old_electric)->toBe(10.0)
        ->and((float) $sameDayInvoiceReading->old_water)->toBe(5.0)
        ->and((float) $sameDayInvoiceReading->new_electric)->toBe(15.0)
        ->and((float) $sameDayInvoiceReading->new_water)->toBe(7.0);

    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertSee('data-electric="15.00"', false)
        ->assertSee('data-water="7.00"', false);

    $nextMonth = now()->copy()->addMonthNoOverflow()->startOfMonth();
    $this->post(route('invoices.store'), [
        'contract_id' => $contract->id,
        'reading_date' => $nextMonth->toDateString(),
        'new_electric' => 18,
        'new_water' => 9,
    ])->assertRedirect();

    $nextReading = MeterReading::query()
        ->where('contract_id', $contract->id)
        ->whereDate('reading_date', $nextMonth->toDateString())
        ->firstOrFail();

    expect((float) $nextReading->old_electric)->toBe(15.0)
        ->and((float) $nextReading->old_water)->toBe(7.0)
        ->and((float) $nextReading->new_electric)->toBe(18.0)
        ->and((float) $nextReading->new_water)->toBe(9.0);
});

test('meter reading unique index migration can be rolled back and reapplied', function () {
    $migration = require database_path('migrations/2026_12_12_124208_remove_reading_date_unique_from_meter_readings_table.php');

    $migration->down();

    expect(Schema::hasIndex('meter_readings', 'meter_readings_contract_id_reading_date_unique', 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('meter_readings', ['contract_id']))->toBeFalse();

    $migration->up();

    expect(Schema::hasIndex('meter_readings', ['contract_id']))->toBeTrue()
        ->and(Schema::hasIndex('meter_readings', 'meter_readings_contract_id_reading_date_unique', 'unique'))->toBeFalse();
});

test('new meter readings lower than previous values are rejected without creating records', function () {
    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), [
            'contract_id' => $this->contract->id,
            'reading_date' => '2026-11-30',
            'new_electric' => 9,
            'new_water' => 6,
        ])
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors([
            'new_electric' => 'លេខកុងទ័រថ្មីមិនអាចតូចជាងលេខកុងទ័រចាស់បានទេ (The new meter reading cannot be less than the previous reading).',
            'new_water' => 'លេខកុងទ័រថ្មីមិនអាចតូចជាងលេខកុងទ័រចាស់បានទេ (The new meter reading cannot be less than the previous reading).',
        ]);

    $this->assertDatabaseCount('meter_readings', 1);
    $this->assertDatabaseCount('invoices', 0);
});

test('an active contract with an invoice for the selected month is shown disabled and cannot be billed twice', function () {
    $billingDate = now()->copy()->startOfMonth()->addDays(14);
    Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $this->baseline->id,
        'invoice_date' => $billingDate->toDateString(),
        'total_amount' => 50,
        'payment_status' => 'paid',
    ]);

    $this->get(route('invoices.create'))
        ->assertOk()
        ->assertSee('Already billed this month')
        ->assertSee('data-billed-months="'.$billingDate->format('Y-m').'"', false);

    $this->from(route('invoices.create'))
        ->post(route('invoices.store'), [
            'contract_id' => $this->contract->id,
            'reading_date' => $billingDate->copy()->addDays(1)->toDateString(),
            'new_electric' => 12,
            'new_water' => 6,
        ])
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors([
            'contract_id' => 'កិច្ចសន្យានេះមានវិក្កយបត្ររួចហើយសម្រាប់ខែនេះ (This contract already has an invoice for the selected month).',
        ]);

    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseCount('meter_readings', 1);
});

test('invoice uses room type base price when no agreed rent is set', function () {
    $this->contract->update(['agreed_rent' => null]);

    $this->post(route('invoices.store'), [
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'new_electric' => 14,
        'new_water' => 7,
    ])->assertRedirect();

    $invoice = Invoice::firstOrFail();
    expect((float) $invoice->room_rent)->toBe(60.0)
        ->and((float) $invoice->electric_cost)->toBe(1.0)
        ->and((float) $invoice->water_cost)->toBe(1.0)
        ->and((float) $invoice->total_amount)->toBe(62.0);
});

test('invoice payment creates a payment, blocks unpaid checkout, then allows checkout', function () {
    $reading = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'old_electric' => 10,
        'new_electric' => 20,
        'old_water' => 5,
        'new_water' => 8,
    ]);
    $invoice = Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => '2026-11-30',
        'total_amount' => 54,
        'payment_status' => 'unpaid',
    ]);

    $this->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('វិក្កយបត្របង់ប្រាក់បន្ទប់ជួល')
        ->assertSee('ACLEDA KHQR')
        ->assertSee('Download PNG')
        ->assertSee('width: 300px;')
        ->assertSee('width: 55mm !important;')
        ->assertSee('Confirm Payment');

    $this->patch(route('contracts.checkout', $this->contract))
        ->assertSessionHas('error');
    expect($this->contract->fresh()->status)->toBe('active');

    $this->post(route('invoices.pay', $invoice), [
        'payment_method' => 'khqr',
        'reference_note' => 'ABA transfer 1234',
    ])->assertRedirect(route('invoices.show', $invoice));

    $this->assertDatabaseHas('payments', [
        'invoice_id' => $invoice->id,
        'amount_paid' => 54,
        'payment_method' => 'khqr',
        'reference_note' => 'ABA transfer 1234',
    ]);
    $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'payment_status' => 'paid']);

    $this->post(route('invoices.pay', $invoice), ['payment_method' => 'cash'])
        ->assertSessionHas('error');
    $this->assertDatabaseCount('payments', 1);

    $this->patch(route('contracts.checkout', $this->contract))
        ->assertRedirect(route('contracts.show', $this->contract));
    $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'status' => 'ended']);
    $this->assertDatabaseHas('rooms', ['id' => $this->room->id, 'status' => 'available']);
});

test('invoice list supports paid status filtering', function () {
    $reading = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'old_electric' => 10,
        'new_electric' => 11,
        'old_water' => 5,
        'new_water' => 6,
    ]);
    $invoice = Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => '2026-11-30',
        'total_amount' => 51,
        'payment_status' => 'paid',
    ]);

    $this->get(route('invoices.index', ['status' => 'paid']))
        ->assertOk()
        ->assertSee('#'.$invoice->id)
        ->assertSee('សុខ ដារ៉ា');

    $this->get(route('invoices.index', ['status' => 'unpaid']))
        ->assertOk()
        ->assertDontSee('#'.$invoice->id);
});

test('unpaid invoice charges can be edited and the total is recalculated from saved meter readings', function () {
    $reading = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'old_electric' => 10,
        'new_electric' => 20,
        'old_water' => 5,
        'new_water' => 8,
    ]);
    $invoice = Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => '2026-11-30',
        'total_amount' => 54,
        'payment_status' => 'unpaid',
        'room_rent' => 50,
        'electric_rate' => 0.25,
        'electric_cost' => 2.5,
        'water_rate' => 0.50,
        'water_cost' => 1.5,
        'extra_fee' => 0,
    ]);

    $this->get(route('invoices.edit', $invoice))
        ->assertOk()
        ->assertSee('Garbage / Service Fee')
        ->assertSee('INV-101');

    $this->put(route('invoices.update', $invoice), [
        'room_rent' => 50,
        'electric_rate' => 0.25,
        'water_rate' => 0.50,
        'extra_fee' => 5,
    ])->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();
    expect((float) $invoice->extra_fee)->toBe(5.0)
        ->and((float) $invoice->electric_cost)->toBe(2.5)
        ->and((float) $invoice->water_cost)->toBe(1.5)
        ->and((float) $invoice->total_amount)->toBe(59.0);
    $this->assertDatabaseHas('meter_readings', [
        'id' => $reading->id,
        'new_electric' => 20,
        'new_water' => 8,
    ]);
});

test('paid invoices cannot be edited', function () {
    $reading = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'old_electric' => 10,
        'new_electric' => 20,
        'old_water' => 5,
        'new_water' => 8,
    ]);
    $invoice = Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => '2026-11-30',
        'total_amount' => 54,
        'payment_status' => 'paid',
        'room_rent' => 50,
        'electric_rate' => 0.25,
        'electric_cost' => 2.5,
        'water_rate' => 0.50,
        'water_cost' => 1.5,
        'extra_fee' => 0,
    ]);

    $this->get(route('invoices.edit', $invoice))
        ->assertRedirect(route('invoices.show', $invoice))
        ->assertSessionHas('error');

    $this->put(route('invoices.update', $invoice), [
        'room_rent' => 50,
        'electric_rate' => 0.25,
        'water_rate' => 0.50,
        'extra_fee' => 10,
    ])->assertRedirect(route('invoices.show', $invoice))
        ->assertSessionHas('error');

    expect((float) $invoice->fresh()->total_amount)->toBe(54.0);
});

test('invoice export is a UTF-8 BOM CSV with invoice rows', function () {
    $reading = MeterReading::create([
        'contract_id' => $this->contract->id,
        'reading_date' => '2026-11-30',
        'old_electric' => 10,
        'new_electric' => 11,
        'old_water' => 5,
        'new_water' => 6,
    ]);
    Invoice::create([
        'contract_id' => $this->contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => '2026-11-30',
        'total_amount' => 51,
        'payment_status' => 'unpaid',
    ]);

    $response = $this->get(route('invoices.export'));
    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('content-disposition');

    $csv = $response->streamedContent();
    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain('Invoice #')
        ->and($csv)->toContain('សុខ ដារ៉ា')
        ->and($csv)->toContain('INV-101');
});

test('serves the configured ACLEDA KHQR image from public storage', function () {
    $this->get(route('invoices.khqr-image'))
        ->assertOk()
        ->assertHeader('content-type', 'image/png');
});
