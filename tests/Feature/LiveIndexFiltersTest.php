<?php

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function liveIndexRoom(string $number, string $status, float $price): Room
{
    $roomType = RoomType::create([
        'type_name' => 'Live Filter Type '.$number,
        'base_price' => $price,
    ]);

    return Room::create([
        'room_number' => $number,
        'room_type_id' => $roomType->id,
        'status' => $status,
    ]);
}

function liveIndexContract(Room $room, string $name, string $phone, string $status, float $rent, int $dateOffset): Contract
{
    $tenant = Tenant::create([
        'full_name' => $name,
        'phone' => $phone,
    ]);

    return Contract::create([
        'tenant_id' => $tenant->id,
        'room_id' => $room->id,
        'start_date' => now()->subDays($dateOffset)->toDateString(),
        'end_date' => now()->addDays($dateOffset)->toDateString(),
        'deposit_amount' => 50,
        'agreed_rent' => $rent,
        'status' => $status,
    ]);
}

function liveIndexInvoice(Contract $contract, float $amount, string $status, int $dateOffset): Invoice
{
    $invoiceDate = now()->subDays($dateOffset)->toDateString();
    $reading = MeterReading::create([
        'contract_id' => $contract->id,
        'reading_date' => $invoiceDate,
        'old_electric' => 0,
        'new_electric' => 1,
        'old_water' => 0,
        'new_water' => 1,
    ]);

    return Invoice::create([
        'contract_id' => $contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => $invoiceDate,
        'total_amount' => $amount,
        'payment_status' => $status,
    ]);
}

test('room index searches and filters rooms and ajax sorting returns only its table partial', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $first = liveIndexRoom('LIVE-101', 'available', 45);
    liveIndexRoom('LIVE-102', 'available', 100);
    liveIndexRoom('LIVE-103', 'occupied', 70);

    $this->get(route('rooms.index', ['search' => 'Live Filter Type LIVE-103', 'status' => 'occupied']))
        ->assertOk()
        ->assertSee('LIVE-103')
        ->assertDontSee('LIVE-101');

    $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('rooms.index', ['status' => 'available', 'sort' => 'base_price_desc']));

    $response->assertOk()
        ->assertSee('LIVE-102')
        ->assertSee('LIVE-101')
        ->assertDontSee('<!DOCTYPE html');

    expect(strpos($response->getContent(), 'LIVE-102'))
        ->toBeLessThan(strpos($response->getContent(), 'LIVE-101'));

    $this->get(route('rooms.index', ['status' => 'invalid', 'sort' => 'invalid']))
        ->assertOk()
        ->assertSee('LIVE-103')
        ->assertSee('LIVE-101');

    expect($first->roomType->type_name)->toContain('LIVE-101');
});

test('contract index searches, filters status, and sorts by due date or rent', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $earlierRoom = liveIndexRoom('CON-LIVE-101', 'occupied', 45);
    $laterRoom = liveIndexRoom('CON-LIVE-102', 'occupied', 60);
    $endedRoom = liveIndexRoom('CON-LIVE-103', 'available', 75);
    liveIndexContract($earlierRoom, 'Search Tenant One', '010111111', 'active', 50, 5);
    liveIndexContract($laterRoom, 'Search Tenant Two', '010222222', 'active', 120, 15);
    liveIndexContract($endedRoom, 'Ended Search Tenant', '010333333', 'ended', 80, 2);

    $this->get(route('contracts.index', ['search' => '010111111', 'status' => 'active']))
        ->assertOk()
        ->assertSee('Search Tenant One')
        ->assertDontSee('Search Tenant Two');

    $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('contracts.index', ['status' => 'active', 'sort' => 'agreed_rent']));

    $response->assertOk()
        ->assertSee('Search Tenant Two')
        ->assertSee('Search Tenant One')
        ->assertDontSee('Ended Search Tenant')
        ->assertDontSee('<!DOCTYPE html');
    expect(strpos($response->getContent(), 'Search Tenant Two'))
        ->toBeLessThan(strpos($response->getContent(), 'Search Tenant One'));

    $dueSoon = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('contracts.index', ['sort' => 'end_date_soon']));
    $dueSoon->assertOk();
    expect(strpos($dueSoon->getContent(), 'Ended Search Tenant'))
        ->toBeLessThan(strpos($dueSoon->getContent(), 'Search Tenant One'));

    $this->get(route('contracts.index', ['status' => 'ended']))
        ->assertOk()
        ->assertSee('Ended Search Tenant')
        ->assertDontSee('Search Tenant One');
});

test('invoice index searches by tenant room or id, filters payment status, and sorts amounts', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $firstContract = liveIndexContract(
        liveIndexRoom('INV-LIVE-101', 'occupied', 45),
        'Invoice Search Tenant One',
        '011111111',
        'active',
        45,
        20,
    );
    $secondContract = liveIndexContract(
        liveIndexRoom('INV-LIVE-102', 'occupied', 60),
        'Invoice Search Tenant Two',
        '022222222',
        'active',
        60,
        10,
    );
    $thirdContract = liveIndexContract(
        liveIndexRoom('INV-LIVE-103', 'occupied', 75),
        'Invoice Search Tenant Three',
        '033333333',
        'active',
        75,
        5,
    );
    $unpaidInvoice = liveIndexInvoice($firstContract, 40, 'unpaid', 20);
    liveIndexInvoice($secondContract, 90, 'paid', 10);
    liveIndexInvoice($thirdContract, 120, 'paid', 5);

    $this->get(route('invoices.index', ['search' => 'Invoice Search Tenant One', 'status' => 'unpaid']))
        ->assertOk()
        ->assertSee('Invoice Search Tenant One')
        ->assertDontSee('Invoice Search Tenant Two');

    $this->get(route('invoices.index', ['search' => 'INV-LIVE-102']))
        ->assertOk()
        ->assertSee('Invoice Search Tenant Two')
        ->assertDontSee('Invoice Search Tenant One');

    $this->get(route('invoices.index', ['search' => (string) $unpaidInvoice->id]))
        ->assertOk()
        ->assertSee('#'.$unpaidInvoice->id);

    $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('invoices.index', ['status' => 'paid', 'sort' => 'highest_amount']));

    $response->assertOk()
        ->assertSee('Invoice Search Tenant Two')
        ->assertSee('Invoice Search Tenant Three')
        ->assertDontSee('Invoice Search Tenant One')
        ->assertDontSee('<!DOCTYPE html');
    expect(strpos($response->getContent(), 'Invoice Search Tenant Three'))
        ->toBeLessThan(strpos($response->getContent(), 'Invoice Search Tenant Two'));

    $staff = User::factory()->create(['role' => 'staff']);
    $this->actingAs($staff)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get(route('invoices.index', ['status' => 'unpaid']))
        ->assertOk()
        ->assertSee('Invoice Search Tenant One')
        ->assertDontSee(route('invoices.edit', $unpaidInvoice))
        ->assertDontSee('>Pay</a>', false);
});
