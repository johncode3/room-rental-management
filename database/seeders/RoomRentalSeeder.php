<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class RoomRentalSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@rental.com'], [
            'name' => 'Rental Owner',
            'password' => '1234',
            'role' => 'admin',
        ]);
        User::updateOrCreate(['email' => 'staff@rental.com'], [
            'name' => 'Rental Staff',
            'password' => '1234',
            'role' => 'staff',
        ]);

        $roomTypeDefinitions = [
            ['type_name' => 'បន្ទប់កង្ហារ (គ្រែ១)', 'base_price' => 45, 'description' => 'បន្ទប់កង្ហារមួយគ្រែ ស្អាត និងមានខ្យល់ចេញចូលល្អ'],
            ['type_name' => 'បន្ទប់កង្ហារ (គ្រែ២)', 'base_price' => 60, 'description' => 'បន្ទប់កង្ហារពីរគ្រែ សាកសមសម្រាប់ស្នាក់នៅជាមួយគ្រួសារ'],
            ['type_name' => 'បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ១)', 'base_price' => 80, 'description' => 'បន្ទប់ម៉ាស៊ីនត្រជាក់មួយគ្រែ មានផាសុកភាព'],
            ['type_name' => 'បន្ទប់ម៉ាស៊ីនត្រជាក់ (គ្រែ២)', 'base_price' => 110, 'description' => 'បន្ទប់ម៉ាស៊ីនត្រជាក់ពីរគ្រែ ធំទូលាយ'],
            ['type_name' => 'បន្ទប់ធំ + ផ្ទះបាយ (VIP)', 'base_price' => 150, 'description' => 'បន្ទប់ VIP មានផ្ទះបាយ និងកន្លែងរស់នៅធំទូលាយ'],
        ];

        $roomTypes = collect($roomTypeDefinitions)
            ->map(fn (array $attributes): RoomType => RoomType::updateOrCreate(
                ['type_name' => $attributes['type_name']],
                $attributes,
            ))
            ->values();

        $roomDefinitions = [
            ['room_number' => '101', 'status' => 'occupied'],
            ['room_number' => '102', 'status' => 'occupied'],
            ['room_number' => '103', 'status' => 'occupied'],
            ['room_number' => '104', 'status' => 'occupied'],
            ['room_number' => '105', 'status' => 'available'],
            ['room_number' => '106', 'status' => 'available'],
            ['room_number' => '201', 'status' => 'occupied'],
            ['room_number' => '202', 'status' => 'occupied'],
            ['room_number' => '203', 'status' => 'occupied'],
            ['room_number' => '204', 'status' => 'occupied'],
            ['room_number' => '205', 'status' => 'available'],
            ['room_number' => '206', 'status' => 'available'],
            ['room_number' => '301', 'status' => 'occupied'],
            ['room_number' => '302', 'status' => 'occupied'],
            ['room_number' => '303', 'status' => 'occupied'],
            ['room_number' => '304', 'status' => 'available'],
            ['room_number' => '305', 'status' => 'maintenance'],
            ['room_number' => '306', 'status' => 'maintenance'],
        ];

        $rooms = collect($roomDefinitions)
            ->values()
            ->mapWithKeys(function (array $attributes, int $index) use ($roomTypes): array {
                $room = Room::withTrashed()->updateOrCreate(
                    ['room_number' => $attributes['room_number']],
                    [
                        ...$attributes,
                        'room_type_id' => $roomTypes[$index % $roomTypes->count()]->id,
                    ],
                );

                if ($room->trashed()) {
                    $room->restore();
                }

                return [$room->room_number => $room->load('roomType')];
            });

        $deletedRoom = Room::withTrashed()->updateOrCreate(
            ['room_number' => '307'],
            [
                'room_type_id' => $roomTypes[4]->id,
                'status' => 'available',
            ],
        );
        if (! $deletedRoom->trashed()) {
            $deletedRoom->delete();
        }

        RoomType::query()
            ->whereIn('type_name', [
                'បន្ទប់កង្ហារ (ធម្មតា)',
                'បន្ទប់ម៉ាស៊ីនត្រជាក់ (ធំ + ផ្ទះបាយ)',
            ])
            ->whereNotIn('id', Room::withTrashed()->select('room_type_id'))
            ->delete();

        $tenantDefinitions = [
            ['full_name' => 'សុខ ដារ៉ា', 'phone' => '012 345 678', 'national_id' => 'KH-10001', 'emergency_contact' => 'ដារ៉ា ធារា - 012 222 333'],
            ['full_name' => 'ចាន់ ស្រីនិច', 'phone' => '097 456 789', 'national_id' => 'KH-10002', 'emergency_contact' => 'ស្រីមុំ - 097 111 222'],
            ['full_name' => 'កែវ វិបុល', 'phone' => '010 987 654', 'national_id' => 'KH-10003', 'emergency_contact' => 'កែវ សុធា - 010 333 444'],
            ['full_name' => 'លី សុជាតា', 'phone' => '088 222 111', 'national_id' => 'KH-10004', 'emergency_contact' => 'លី បូពា - 088 555 666'],
            ['full_name' => 'ហេង វណ្ណា', 'phone' => '096 310 501', 'national_id' => 'KH-10005', 'emergency_contact' => 'ហេង សុភា - 096 310 511'],
            ['full_name' => 'ពៅ មុនីរ័ត្ន', 'phone' => '097 310 502', 'national_id' => 'KH-10006', 'emergency_contact' => 'ពៅ ស្រីពៅ - 097 310 512'],
            ['full_name' => 'ឆេង សុភ័ក្រ', 'phone' => '098 310 503', 'national_id' => 'KH-10007', 'emergency_contact' => 'ឆេង វណ្ណា - 098 310 513'],
            ['full_name' => 'នាង ចាន់ថា', 'phone' => '099 310 504', 'national_id' => 'KH-10008', 'emergency_contact' => 'នាង ស្រីនាង - 099 310 514'],
            ['full_name' => 'ម៉ៅ សុវណ្ណ', 'phone' => '010 310 505', 'national_id' => 'KH-10009', 'emergency_contact' => 'ម៉ៅ ដារ៉ា - 010 310 515'],
            ['full_name' => 'កង ស្រីពៅ', 'phone' => '011 310 506', 'national_id' => 'KH-10010', 'emergency_contact' => 'កង សុភា - 011 310 516'],
            ['full_name' => 'ឈុន វិសាល', 'phone' => '012 310 507', 'national_id' => 'KH-10011', 'emergency_contact' => 'ឈុន វណ្ណា - 012 310 517'],
            ['full_name' => 'ស៊ន មាលា', 'phone' => '015 310 508', 'national_id' => 'KH-10012', 'emergency_contact' => 'ស៊ន មុនី - 015 310 518'],
            ['full_name' => 'គង់ រតនា', 'phone' => '016 310 509', 'national_id' => 'KH-10013', 'emergency_contact' => 'គង់ សុភ័ក្រ - 016 310 519'],
            ['full_name' => 'ឡុង ស្រីមុំ', 'phone' => '017 310 510', 'national_id' => 'KH-10014', 'emergency_contact' => 'ឡុង សុជាតា - 017 310 520'],
            ['full_name' => 'ឃឹម បញ្ញា', 'phone' => '018 310 511', 'national_id' => 'KH-10015', 'emergency_contact' => 'ឃឹម ដារ៉ា - 018 310 521'],
        ];

        $tenants = collect($tenantDefinitions)
            ->map(fn (array $attributes): Tenant => Tenant::updateOrCreate(
                ['national_id' => $attributes['national_id']],
                $attributes,
            ))
            ->values();

        $today = now();
        $activeRooms = collect($roomDefinitions)
            ->filter(fn (array $room): bool => $room['status'] === 'occupied')
            ->values();

        foreach ($activeRooms as $index => $roomDefinition) {
            $room = $rooms[$roomDefinition['room_number']];
            $tenant = $tenants[$index];
            $endDate = $index < 3 ? $today->copy()->addDays(5 + (7 * $index)) : null;

            $contract = $this->saveContract(
                $tenant,
                $room,
                $today->copy()->subMonths(6)->startOfMonth()->addDays($index),
                $endDate,
                'active',
            );
            $this->seedBillingHistory($contract, $index, $today);
        }

        $availableRooms = collect($roomDefinitions)
            ->filter(fn (array $room): bool => $room['status'] === 'available')
            ->values();

        foreach (range(0, 3) as $index) {
            $roomDefinition = $availableRooms[$index];
            $room = $rooms[$roomDefinition['room_number']];
            $tenant = $tenants[$index + 11];

            $this->saveContract(
                $tenant,
                $room,
                $today->copy()->subYear()->startOfMonth()->addDays($index),
                $today->copy()->subMonths(2)->startOfMonth()->addDays($index),
                'ended',
            );
        }
    }

    private function saveContract(Tenant $tenant, Room $room, Carbon $startDate, ?Carbon $endDate, string $status): Contract
    {
        $contract = Contract::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', $status)
            ->latest('id')
            ->first() ?? new Contract;

        $contract->fill([
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate?->toDateString(),
            'deposit_amount' => (float) $room->roomType->base_price,
            'agreed_rent' => (float) $room->roomType->base_price,
            'occupants_count' => 1 + ($tenant->id % 3),
            'notes' => $status === 'active' ? 'Sample Cambodian rental contract.' : 'Returning tenant demo record.',
            'status' => $status,
        ])->save();

        $room->update(['status' => $status === 'active' ? 'occupied' : $room->status]);

        return $contract;
    }

    private function seedBillingHistory(Contract $contract, int $tenantIndex, Carbon $today): void
    {
        $roomRent = (float) $contract->agreed_rent;
        $electricUsage = 22 + ($tenantIndex % 8);
        $waterUsage = 4 + ($tenantIndex % 4);
        $initialElectric = 100 + (20 * $tenantIndex);
        $initialWater = 30 + (5 * $tenantIndex);

        for ($monthOffset = 0; $monthOffset < 4; $monthOffset++) {
            $invoiceDate = $today->copy()
                ->startOfMonth()
                ->subMonths(3 - $monthOffset);
            $oldElectric = $initialElectric + ($electricUsage * $monthOffset);
            $newElectric = $oldElectric + $electricUsage;
            $oldWater = $initialWater + ($waterUsage * $monthOffset);
            $newWater = $oldWater + $waterUsage;
            $reading = MeterReading::query()
                ->where('contract_id', $contract->id)
                ->whereDate('reading_date', $invoiceDate->toDateString())
                ->first() ?? new MeterReading;
            $reading->fill([
                'contract_id' => $contract->id,
                'reading_date' => $invoiceDate->toDateString(),
                'old_electric' => $oldElectric,
                'new_electric' => $newElectric,
                'old_water' => $oldWater,
                'new_water' => $newWater,
            ])->save();

            $isUnpaid = ($monthOffset === 2 && $tenantIndex >= 9)
                || ($monthOffset === 3 && $tenantIndex >= 7 && $tenantIndex < 9);
            $electricRate = 0.25;
            $waterRate = 0.50;
            $electricCost = round($electricUsage * $electricRate, 2);
            $waterCost = round($waterUsage * $waterRate, 2);
            $extraFee = $tenantIndex % 4 === 0 ? 3.00 : 0.00;
            $totalAmount = round($roomRent + $electricCost + $waterCost + $extraFee, 2);

            $invoice = Invoice::query()
                ->where('contract_id', $contract->id)
                ->where('meter_reading_id', $reading->id)
                ->whereDate('invoice_date', $invoiceDate->toDateString())
                ->first() ?? new Invoice;
            $invoice->fill([
                'contract_id' => $contract->id,
                'meter_reading_id' => $reading->id,
                'invoice_date' => $invoiceDate->toDateString(),
                'total_amount' => $totalAmount,
                'payment_status' => $isUnpaid ? 'unpaid' : 'paid',
                'room_rent' => $roomRent,
                'electric_rate' => $electricRate,
                'electric_cost' => $electricCost,
                'water_rate' => $waterRate,
                'water_cost' => $waterCost,
                'extra_fee' => $extraFee,
            ])->save();

            if (! $isUnpaid) {
                $paymentDate = $invoiceDate->copy()->addDays(2);
                if ($paymentDate->greaterThan($today)) {
                    $paymentDate = $today->copy();
                }

                $payment = Payment::query()
                    ->where('invoice_id', $invoice->id)
                    ->whereDate('payment_date', $paymentDate->toDateString())
                    ->first() ?? new Payment;
                $payment->fill([
                    'invoice_id' => $invoice->id,
                    'payment_date' => $paymentDate->toDateString(),
                    'amount_paid' => $totalAmount,
                    'payment_method' => ($tenantIndex + $monthOffset) % 2 === 0 ? 'cash' : 'khqr',
                    'reference_note' => ($tenantIndex + $monthOffset) % 2 === 0
                        ? 'Cash payment demo'
                        : 'KHQR payment demo',
                ])->save();
            }
        }
    }
}
