<?php

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeReportRoom(string $number): Room
{
    $roomType = RoomType::create([
        'type_name' => 'Report Room '.$number,
        'base_price' => 60,
    ]);

    return Room::create([
        'room_number' => $number,
        'room_type_id' => $roomType->id,
        'status' => 'available',
    ]);
}

function makeReportContract(Room $room, string $phone): Contract
{
    $tenant = Tenant::create([
        'full_name' => 'Report Tenant '.$phone,
        'phone' => $phone,
    ]);

    return Contract::create([
        'tenant_id' => $tenant->id,
        'room_id' => $room->id,
        'start_date' => now()->subMonths(2)->toDateString(),
        'deposit_amount' => 60,
        'agreed_rent' => 60,
        'status' => 'active',
    ]);
}

test('admin can filter itemized financial reports by month and all time', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $paidContract = makeReportContract(makeReportRoom('RPT-PAID'), '0123456701');
    $paidReading = MeterReading::create([
        'contract_id' => $paidContract->id,
        'reading_date' => now()->toDateString(),
        'old_electric' => 10,
        'new_electric' => 20,
        'old_water' => 5,
        'new_water' => 11,
    ]);
    $paidInvoice = Invoice::create([
        'contract_id' => $paidContract->id,
        'meter_reading_id' => $paidReading->id,
        'invoice_date' => now()->toDateString(),
        'total_amount' => 70,
        'payment_status' => 'paid',
        'room_rent' => 60,
        'electric_rate' => 0.50,
        'electric_cost' => 5,
        'water_rate' => 0.50,
        'water_cost' => 3,
        'extra_fee' => 2,
    ]);
    Payment::create([
        'invoice_id' => $paidInvoice->id,
        'payment_date' => now()->toDateString(),
        'amount_paid' => 70,
        'payment_method' => 'cash',
    ]);

    $unpaidContract = makeReportContract(makeReportRoom('RPT-UNPAID'), '0123456702');
    $unpaidReading = MeterReading::create([
        'contract_id' => $unpaidContract->id,
        'reading_date' => now()->subMonth()->toDateString(),
        'old_electric' => 20,
        'new_electric' => 28,
        'old_water' => 11,
        'new_water' => 15,
    ]);
    Invoice::create([
        'contract_id' => $unpaidContract->id,
        'meter_reading_id' => $unpaidReading->id,
        'invoice_date' => now()->subMonth()->toDateString(),
        'total_amount' => 47,
        'payment_status' => 'unpaid',
        'room_rent' => 40,
        'electric_rate' => 0.50,
        'electric_cost' => 4,
        'water_rate' => 0.50,
        'water_cost' => 2,
        'extra_fee' => 1,
    ]);

    $this->get(route('reports.index', [
        'month' => now()->month,
        'year' => now()->year,
    ]))
        ->assertOk()
        ->assertSee('របាយការណ៍ហិរញ្ញវត្ថុ (Financial Reports)')
        ->assertSee('ខែ '.str_pad((string) now()->month, 2, '0', STR_PAD_LEFT))
        ->assertSee('លេខវិក្កយបត្រ')
        ->assertSee('បន្ទប់ &amp; អ្នកជួល', false)
        ->assertSee('កាលបរិច្ឆេទ')
        ->assertSee('ថ្លៃបន្ទប់')
        ->assertSee('ចំណូលថ្លៃបន្ទប់សុទ្ធ (Room Rent Income)')
        ->assertSee('ប្រាក់ភ្លើងប្រមូលបាន (សម្រាប់បង់ EDC)')
        ->assertSee('ប្រាក់ទឹកប្រមូលបាន (រដ្ឋាករទឹក)')
        ->assertSee('សេវាបន្ថែម (សំរាម / WiFi)')
        ->assertSee('សាច់ប្រាក់ប្រមូលបានសរុប (Rent + Utilities)')
        ->assertSee('ទឹកប្រាក់មិនទាន់បង់ (Unpaid)')
        ->assertSee('សម្គាល់៖ ថ្លៃទឹក ភ្លើង និងសេវាផ្សេងៗ')
        ->assertSee('សេវាបន្ថែម')
        ->assertSee('បង់រួច')
        ->assertSee('ទាញជា Excel (.csv)')
        ->assertSee('បោះពុម្ពរបាយការណ៍ (Print)')
        ->assertSee("period.addEventListener('change', () => filterForm.requestSubmit())", false)
        ->assertSee("document.getElementById('month').addEventListener('change', () => filterForm.requestSubmit())", false)
        ->assertSee("document.getElementById('year').addEventListener('change', () => filterForm.requestSubmit())", false)
        ->assertDontSee('ស្វែងរក (Filter)')
        ->assertSee(now()->format('d/m/Y'))
        ->assertSee('RPT-PAID')
        ->assertDontSee('RPT-UNPAID')
        ->assertSee('$70.00');

    $this->get(route('reports.index', ['period' => 'all']))
        ->assertOk()
        ->assertSee('សង្ខេបគ្រប់ពេលវេលា (All Time Summary)')
        ->assertSee('RPT-PAID')
        ->assertSee('RPT-UNPAID')
        ->assertSee('មិនទាន់បង់')
        ->assertSee('$100.00')
        ->assertSee('$9.00')
        ->assertSee('$5.00')
        ->assertSee('$3.00')
        ->assertSee('$70.00')
        ->assertSee('$47.00');
});

test('admin can view trash and restore a soft-deleted room', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $room = makeReportRoom('TRASH-101');
    $room->delete();

    $this->get(route('rooms.trash'))
        ->assertOk()
        ->assertSee('TRASH-101')
        ->assertSee('Restore / ទាញមកវិញ');

    $this->post(route('rooms.restore', $room->id))
        ->assertRedirect(route('rooms.trash'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'deleted_at' => null,
    ]);
    expect(Room::findOrFail($room->id)->trashed())->toBeFalse();
});

test('staff receives forbidden on financial reports and room trash or restore', function () {
    $this->actingAs(User::factory()->create(['role' => 'staff']));

    $room = makeReportRoom('TRASH-102');
    $room->delete();

    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('rooms.trash'))->assertForbidden();
    $this->post(route('rooms.restore', $room->id))->assertForbidden();
});
