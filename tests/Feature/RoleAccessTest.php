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
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function roleAccessRoom(string $number, string $status = 'occupied'): Room
{
    $roomType = RoomType::create([
        'type_name' => 'Role Test Room '.$number,
        'base_price' => 60,
    ]);

    return Room::create([
        'room_number' => $number,
        'room_type_id' => $roomType->id,
        'status' => $status,
    ]);
}

function roleAccessContract(Room $room, ?string $endDate = null): Contract
{
    $tenant = Tenant::create([
        'full_name' => 'Role Test Tenant',
        'phone' => '012345678',
    ]);

    return Contract::create([
        'tenant_id' => $tenant->id,
        'room_id' => $room->id,
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => $endDate,
        'deposit_amount' => 60,
        'agreed_rent' => 55,
        'status' => 'active',
    ]);
}

function roleAccessReading(Contract $contract): MeterReading
{
    return MeterReading::create([
        'contract_id' => $contract->id,
        'reading_date' => now()->toDateString(),
        'old_electric' => 100,
        'new_electric' => 100,
        'old_water' => 20,
        'new_water' => 20,
    ]);
}

test('guests are redirected to login for application pages', function () {
    $this->get(route('login'))->assertOk()->assertSee('Demo Accounts');
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('rooms.index'))->assertRedirect(route('login'));
    $this->get(route('invoices.index'))->assertRedirect(route('login'));
});

test('users can log in and log out using session authentication', function () {
    $user = User::factory()->create([
        'email' => 'staff@rental.com',
        'password' => 'password',
        'role' => 'staff',
    ]);

    $this->post(route('login.store'), [
        'email' => 'staff@rental.com',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'))
        ->assertSessionHas('_token');

    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('staff can view permitted sections and the interface hides administrator actions', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $room = roleAccessRoom('STAFF-101');
    $contract = roleAccessContract($room);

    $this->actingAs($staff)
        ->get(route('rooms.index'))
        ->assertOk()
        ->assertSee('STAFF-101')
        ->assertDontSee('Add Room')
        ->assertDontSee('Trash / ទិន្នន័យបានលុប');

    $this->get(route('rooms.show', $room))
        ->assertOk()
        ->assertDontSee('Edit Room');

    $this->get(route('contracts.index'))
        ->assertOk()
        ->assertSee('Role Test Tenant')
        ->assertDontSee('New Check-In')
        ->assertDontSee('href="'.route('contracts.edit', $contract).'"', false)
        ->assertDontSee(route('contracts.checkout', $contract));

    $this->get(route('contracts.show', $contract))
        ->assertOk()
        ->assertSee('Active')
        ->assertDontSee(route('contracts.edit', $contract))
        ->assertDontSee(route('contracts.checkout', $contract));

    $this->get(route('invoices.index'))
        ->assertOk()
        ->assertDontSee('Export Excel')
        ->assertDontSee('Reports');
});

test('staff can create invoices and record payments', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $room = roleAccessRoom('PAY-101');
    $contract = roleAccessContract($room);
    roleAccessReading($contract);

    $this->actingAs($staff)
        ->get(route('invoices.create'))
        ->assertOk();

    $this->post(route('invoices.store'), [
        'contract_id' => $contract->id,
        'reading_date' => now()->addDay()->toDateString(),
        'new_electric' => 110,
        'new_water' => 22,
        'electric_rate' => 0.25,
        'water_rate' => 0.50,
        'extra_fee' => 0,
    ])->assertRedirect();

    $invoice = Invoice::firstOrFail();
    $this->get(route('invoices.show', $invoice))->assertOk();

    $this->post(route('invoices.pay', $invoice), [
        'payment_method' => 'cash',
    ])->assertRedirect(route('invoices.show', $invoice));

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'payment_status' => 'paid',
    ]);
    $this->assertDatabaseHas('payments', [
        'invoice_id' => $invoice->id,
        'payment_method' => 'cash',
    ]);
});

test('staff receives forbidden for room deletion, contract checkout, and financial export', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $room = roleAccessRoom('BLOCK-101');
    $contract = roleAccessContract($room);
    $reading = roleAccessReading($contract);
    $invoice = Invoice::create([
        'contract_id' => $contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => now()->toDateString(),
        'total_amount' => 55,
        'payment_status' => 'unpaid',
    ]);

    $this->actingAs($staff)
        ->delete(route('rooms.destroy', $room))
        ->assertForbidden();

    $this->get(route('rooms.create'))->assertForbidden();
    $this->get(route('rooms.edit', $room))->assertForbidden();
    $this->post(route('rooms.store'), [
        'room_number' => 'BLOCK-102',
        'room_type_id' => $room->room_type_id,
        'status' => 'available',
    ])->assertForbidden();
    $this->put(route('rooms.update', $room), [
        'room_number' => 'BLOCK-103',
        'room_type_id' => $room->room_type_id,
        'status' => 'available',
    ])->assertForbidden();

    $this->get(route('contracts.create'))->assertForbidden();
    $this->get(route('contracts.edit', $contract))->assertForbidden();
    $this->post(route('contracts.store'), [])->assertForbidden();
    $this->put(route('contracts.update', $contract), [])->assertForbidden();
    $this->patch(route('contracts.checkout', $contract))
        ->assertForbidden();

    $this->get(route('invoices.export'))
        ->assertForbidden();
    $this->get(route('invoices.edit', $invoice))->assertForbidden();
    $this->put(route('invoices.update', $invoice), [])->assertForbidden();
});

test('dashboard shows operational alerts to staff but keeps finance KPIs admin-only', function () {
    $room = roleAccessRoom('DASH-101');
    $contract = roleAccessContract($room, now()->addDays(10)->toDateString());
    $reading = roleAccessReading($contract);
    $paidInvoice = Invoice::create([
        'contract_id' => $contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => now()->subDays(2)->toDateString(),
        'total_amount' => 55,
        'payment_status' => 'paid',
    ]);
    Payment::create([
        'invoice_id' => $paidInvoice->id,
        'payment_date' => now()->toDateString(),
        'amount_paid' => 55,
        'payment_method' => 'cash',
    ]);
    Invoice::create([
        'contract_id' => $contract->id,
        'meter_reading_id' => $reading->id,
        'invoice_date' => now()->toDateString(),
        'total_amount' => 22,
        'payment_status' => 'unpaid',
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get('/')
        ->assertRedirect(route('dashboard'));

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('ផ្ទាំងគ្រប់គ្រងទូទៅ')
        ->assertSee('គ្រប់គ្រងបន្ទប់')
        ->assertSee('កិច្ចសន្យា និងអ្នកជួល')
        ->assertSee('កុងទ័រ និងវិក្កយបត្រ')
        ->assertSee('របាយការណ៍ហិរញ្ញវត្ថុ')
        ->assertSee('ម្ចាស់ផ្ទះ (Admin)')
        ->assertSee('ចាកចេញ')
        ->assertSee('ប្រព័ន្ធគ្រប់គ្រងបន្ទប់ជួល')
        ->assertSee('កំពុងដំណើរការ')
        ->assertSee('ចំណូលខែនេះ (បានបង់)')
        ->assertSee('$55.00')
        ->assertSee('វិក្កយបត្រមិនទាន់បង់')
        ->assertSee('>1</p>', false)
        ->assertSee('Role Test Tenant')
        ->assertSee('កិច្ចសន្យាជិតផុតកំណត់ (ក្នុង ៣០ ថ្ងៃ)')
        ->assertSee('វិក្កយបត្រមិនទាន់បង់ (ត្រូវប្រមូលប្រាក់)')
        ->assertSee('មើល / បង់ប្រាក់')
        ->assertSee('ពិនិត្យមើល')
        ->assertSee(now()->endOfMonth()->format('d/m/Y'))
        ->assertSee(now()->addDays(10)->format('d/m/Y'))
        ->assertSee('id="roomStatusChart"', false)
        ->assertSee('id="monthlyIncomeChart"', false)
        ->assertSee("Chart.defaults.font.family = \"'Kantumruy Pro', sans-serif\";", false)
        ->assertSee("text: 'ស្ថានភាពបន្ទប់បច្ចុប្បន្ន'", false)
        ->assertSee("text: 'ស្ថិតិចំណូលប្រចាំខែ ($)'", false)
        ->assertSee("label: 'បានបង់'", false)
        ->assertSee("label: 'មិនទាន់បង់'", false);

    $staff = User::factory()->create(['role' => 'staff']);
    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('បុគ្គលិក')
        ->assertSee('វិក្កយបត្រមិនទាន់បង់ (ត្រូវប្រមូលប្រាក់)')
        ->assertSee('Role Test Tenant')
        ->assertSee('វិក្កយបត្រមិនទាន់បង់')
        ->assertDontSee('របាយការណ៍ហិរញ្ញវត្ថុ')
        ->assertDontSee('ចំណូលខែនេះ (បានបង់)')
        ->assertDontSee('$22.00')
        ->assertSee('id="roomStatusChart"', false)
        ->assertDontSee('id="monthlyIncomeChart"', false);
});

test('room rental seeder creates the two demo users with hashed passwords safely', function () {
    Artisan::call('db:seed', [
        '--class' => RoomRentalSeeder::class,
        '--no-interaction' => true,
    ]);
    Artisan::call('db:seed', [
        '--class' => RoomRentalSeeder::class,
        '--no-interaction' => true,
    ]);

    $admin = User::where('email', 'admin@rental.com')->firstOrFail();
    $staff = User::where('email', 'staff@rental.com')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and(Hash::check('1234', $admin->password))->toBeTrue()
        ->and($staff->role)->toBe('staff')
        ->and(Hash::check('1234', $staff->password))->toBeTrue();

    $this->assertDatabaseCount('users', 2);
});
