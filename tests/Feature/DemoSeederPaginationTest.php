<?php

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoomRentalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

function createIndexPaginationData(): void
{
    $roomType = RoomType::create([
        'type_name' => 'Pagination Test Type',
        'base_price' => 45,
    ]);

    foreach (range(1, 11) as $index) {
        $room = Room::create([
            'room_number' => 'PAG-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'room_type_id' => $roomType->id,
            'status' => 'occupied',
        ]);
        $tenant = Tenant::create([
            'full_name' => 'Pagination Tenant '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'phone' => '099 800 '.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'national_id' => 'PAG-ID-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
        ]);
        $contract = Contract::create([
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'start_date' => now()->subDays($index)->toDateString(),
            'deposit_amount' => 45,
            'agreed_rent' => 45,
            'status' => 'active',
        ]);
        $readingDate = now()->subDays($index)->toDateString();
        $reading = MeterReading::create([
            'contract_id' => $contract->id,
            'reading_date' => $readingDate,
            'old_electric' => 0,
            'new_electric' => 1,
            'old_water' => 0,
            'new_water' => 1,
        ]);
        Invoice::create([
            'contract_id' => $contract->id,
            'meter_reading_id' => $reading->id,
            'invoice_date' => $readingDate,
            'total_amount' => 46,
            'payment_status' => 'unpaid',
        ]);
    }
}

test('room contract and invoice index tables paginate ten records and retain query strings', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    createIndexPaginationData();

    $this->get(route('rooms.index'))
        ->assertOk()
        ->assertSee('Total Rooms: 11')
        ->assertSee('page=2');
    $this->get(route('rooms.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('PAG-001');

    $this->get(route('contracts.index'))
        ->assertOk()
        ->assertSee('page=2');
    $this->get(route('contracts.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Pagination Tenant 11');

    $this->get(route('invoices.index', ['status' => 'unpaid']))
        ->assertOk()
        ->assertSee('page=2');
    $this->get(route('invoices.index', ['status' => 'unpaid', 'page' => 2]))
        ->assertOk()
        ->assertSee('Pagination Tenant 11');
});

test('check-in initial meter fields render zero defaults and their unit labels', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $roomType = RoomType::create([
        'type_name' => 'Initial Meter Test Type',
        'base_price' => 45,
    ]);
    Room::create([
        'room_number' => 'METER-101',
        'room_type_id' => $roomType->id,
        'status' => 'available',
    ]);

    $this->get(route('contracts.create'))
        ->assertOk()
        ->assertSee('id="initial_electric" name="initial_electric" type="number" min="0" step="0.01" value="0"', false)
        ->assertSee('id="initial_water" name="initial_water" type="number" min="0" step="0.01" value="0"', false)
        ->assertSee('>kWh</span>', false)
        ->assertSee('>m³</span>', false)
        ->assertSee("initialElectric.value = previousElectric || '0.00';", false)
        ->assertSee("initialWater.value = previousWater || '0.00';", false);
});

test('demo seeder creates a rich dataset and remains idempotent', function () {
    RoomType::create([
        'type_name' => 'បន្ទប់កង្ហារ (ធម្មតា)',
        'base_price' => 45,
    ]);

    Artisan::call('db:seed', [
        '--class' => RoomRentalSeeder::class,
        '--no-interaction' => true,
    ]);
    Artisan::call('db:seed', [
        '--class' => RoomRentalSeeder::class,
        '--no-interaction' => true,
    ]);

    expect(User::count())->toBe(2)
        ->and(RoomType::count())->toBe(5)
        ->and(Room::count())->toBe(18)
        ->and(Room::onlyTrashed()->count())->toBe(1)
        ->and(Tenant::count())->toBe(15)
        ->and(Contract::where('status', 'active')->count())->toBe(11)
        ->and(Contract::where('status', 'ended')->count())->toBe(4)
        ->and(Invoice::count())->toBe(44)
        ->and(Invoice::where('payment_status', 'unpaid')->count())->toBe(4)
        ->and(Payment::count())->toBe(40);

    expect(Invoice::query()->get()->map(fn (Invoice $invoice): string => $invoice->invoice_date->format('Y-m'))->unique())->toHaveCount(4)
        ->and(Payment::query()->distinct()->pluck('payment_method')->all())->toContain('cash', 'khqr')
        ->and(Contract::where('status', 'active')->whereBetween('end_date', [
            now()->toDateString(),
            now()->addDays(30)->toDateString(),
        ])->count())->toBe(3);

    $roomTypePrices = RoomType::whereIn('type_name', [
        'បន្ទប់កង្ហារ (គ្រែ១)',
        'បន្ទប់កង្ហារ (គ្រែ២)',
        'បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ១)',
        'បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ២)',
        'បន្ទប់ធំ + ផ្ទះបាយ (VIP)',
    ])->pluck('base_price', 'type_name')->map(fn ($price): float => (float) $price);

    expect($roomTypePrices)->toHaveCount(5);
    expect($roomTypePrices->get('បន្ទប់កង្ហារ (គ្រែ១)'))->toBe(45.0)
        ->and($roomTypePrices->get('បន្ទប់កង្ហារ (គ្រែ២)'))->toBe(60.0)
        ->and($roomTypePrices->get('បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ១)'))->toBe(80.0)
        ->and($roomTypePrices->get('បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ២)'))->toBe(110.0)
        ->and($roomTypePrices->get('បន្ទប់ធំ + ផ្ទះបាយ (VIP)'))->toBe(150.0);
});
