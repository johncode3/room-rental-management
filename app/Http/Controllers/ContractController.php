<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\MeterReading;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');
        $status = in_array($status, ['all', 'active', 'ended'], true) ? $status : 'all';
        $sort = $request->query('sort', 'newest');
        $sort = in_array($sort, ['newest', 'start_date', 'end_date_soon', 'agreed_rent'], true) ? $sort : 'newest';

        $contractsQuery = Contract::query()
            ->with(['tenant', 'room.roomType'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('tenant', fn (Builder $tenantQuery) => $tenantQuery
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%'))
                        ->orWhereHas('room', fn (Builder $roomQuery) => $roomQuery
                            ->where('room_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status));

        match ($sort) {
            'start_date' => $contractsQuery->orderByDesc('start_date')->orderByDesc('id'),
            'end_date_soon' => $contractsQuery
                ->orderByRaw('CASE WHEN end_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('end_date')
                ->orderByDesc('id'),
            'agreed_rent' => $contractsQuery->orderByDesc('agreed_rent')->orderByDesc('id'),
            default => $contractsQuery->orderByDesc('id'),
        };

        $contracts = $contractsQuery
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('contracts._table', compact('contracts'));
        }

        return view('contracts.index', compact('contracts', 'search', 'status', 'sort'));
    }

    public function create(): View
    {
        $rooms = Room::query()
            ->select('rooms.*')
            ->selectSub(
                DB::table('meter_readings')
                    ->join('contracts', 'contracts.id', '=', 'meter_readings.contract_id')
                    ->whereColumn('contracts.room_id', 'rooms.id')
                    ->orderByDesc('meter_readings.reading_date')
                    ->orderByDesc('meter_readings.id')
                    ->limit(1)
                    ->select('meter_readings.new_electric'),
                'previous_electric',
            )
            ->selectSub(
                DB::table('meter_readings')
                    ->join('contracts', 'contracts.id', '=', 'meter_readings.contract_id')
                    ->whereColumn('contracts.room_id', 'rooms.id')
                    ->orderByDesc('meter_readings.reading_date')
                    ->orderByDesc('meter_readings.id')
                    ->limit(1)
                    ->select('meter_readings.new_water'),
                'previous_water',
            )
            ->with('roomType')
            ->where('status', 'available')
            ->orderBy('room_number')
            ->get();
        $tenants = Tenant::whereDoesntHave('contracts', fn ($query) => $query->where('status', 'active'))
            ->orderBy('full_name')
            ->get();

        return view('contracts.create', compact('rooms', 'tenants'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'existing_tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'full_name' => ['required_without:existing_tenant_id', 'string', 'max:255'],
            'phone' => ['required_without:existing_tenant_id', 'string', 'max:30', 'unique:tenants,phone'],
            'national_id' => ['required_without:existing_tenant_id', 'string', 'max:50', 'unique:tenants,national_id'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'agreed_rent' => ['required', 'numeric', 'min:0'],
            'occupants_count' => ['required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'initial_electric' => ['required', 'numeric', 'min:0'],
            'initial_water' => ['required', 'numeric', 'min:0'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'id_card_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $newFiles = [];
        $oldFiles = [];

        try {
            $contract = DB::transaction(function () use ($validated, $request, &$newFiles, &$oldFiles): ?Contract {
                $room = Room::query()
                    ->whereKey($validated['room_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $room || $room->status !== 'available') {
                    return null;
                }

                if (isset($validated['existing_tenant_id'])) {
                    $tenant = Tenant::query()
                        ->lockForUpdate()
                        ->findOrFail($validated['existing_tenant_id']);

                    if ($tenant->contracts()->where('status', 'active')->lockForUpdate()->first()) {
                        throw ValidationException::withMessages([
                            'existing_tenant_id' => 'អ្នកជួលនេះកំពុងមានកិច្ចសន្យាសកម្មរួចហើយ (This tenant already has an active contract).',
                        ]);
                    }
                } else {
                    $tenant = new Tenant([
                        'full_name' => $validated['full_name'],
                        'phone' => $validated['phone'],
                        'national_id' => $validated['national_id'],
                        'emergency_contact' => $validated['emergency_contact'] ?? null,
                    ]);
                }

                $tenantPhotoUpdates = [];
                foreach ([
                    'profile_photo' => 'tenant_photos',
                    'id_card_photo' => 'tenant_ids',
                ] as $field => $directory) {
                    if ($request->hasFile($field)) {
                        if ($tenant->exists && $tenant->{$field}) {
                            $oldFiles[] = $tenant->{$field};
                        }

                        $tenantPhotoUpdates[$field] = $this->storeTenantPhoto(
                            $request->file($field),
                            $directory,
                            $newFiles,
                        );
                    }
                }

                if (! $tenant->exists) {
                    $tenant->fill($tenantPhotoUpdates)->save();
                } elseif ($tenantPhotoUpdates !== []) {
                    $tenant->update($tenantPhotoUpdates);
                }

                $contract = Contract::create([
                    'tenant_id' => $tenant->id,
                    'room_id' => $room->id,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'] ?? null,
                    'deposit_amount' => $validated['deposit_amount'],
                    'agreed_rent' => $validated['agreed_rent'],
                    'occupants_count' => $validated['occupants_count'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'active',
                ]);

                MeterReading::create([
                    'contract_id' => $contract->id,
                    'reading_date' => $validated['start_date'],
                    'old_electric' => $validated['initial_electric'],
                    'new_electric' => $validated['initial_electric'],
                    'old_water' => $validated['initial_water'],
                    'new_water' => $validated['initial_water'],
                ]);

                $room->update(['status' => 'occupied']);

                return $contract;
            });
        } catch (Throwable $exception) {
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if (! $contract) {
            return back()
                ->withInput()
                ->with('error', 'បន្ទប់នេះមិនទំនេរទៀតទេ។ សូមជ្រើសរើសបន្ទប់ផ្សេង (This room is no longer available. Please choose another room).');
        }

        foreach (array_unique($oldFiles) as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', 'បានចុះកិច្ចសន្យាជួលថ្មីដោយជោគជ័យ (Check-in completed successfully).');
    }

    public function show(Contract $contract): View
    {
        $contract->load([
            'tenant',
            'room.roomType',
            'meterReadings',
            'invoices' => fn ($query) => $query->with('meterReading')->latest('invoice_date'),
        ]);

        return view('contracts.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        $contract->load(['tenant', 'room.roomType']);

        return view('contracts.edit', compact('contract'));
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tenants', 'phone')->ignore($contract->tenant_id),
            ],
            'national_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('tenants', 'national_id')->ignore($contract->tenant_id),
            ],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'agreed_rent' => ['required', 'numeric', 'min:0'],
            'occupants_count' => ['required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'id_card_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $newFiles = [];
        $oldFiles = [];

        try {
            DB::transaction(function () use ($validated, $request, $contract, &$newFiles, &$oldFiles): void {
                $tenant = $contract->tenant;
                $tenantUpdates = [
                    'full_name' => $validated['full_name'],
                    'phone' => $validated['phone'],
                    'national_id' => $validated['national_id'] ?? null,
                    'emergency_contact' => $validated['emergency_contact'] ?? null,
                ];

                foreach ([
                    'profile_photo' => 'tenant_photos',
                    'id_card_photo' => 'tenant_ids',
                ] as $field => $directory) {
                    if ($request->hasFile($field)) {
                        $newPath = $this->storeTenantPhoto(
                            $request->file($field),
                            $directory,
                            $newFiles,
                        );

                        if ($tenant->{$field}) {
                            $oldFiles[] = $tenant->{$field};
                        }

                        $tenantUpdates[$field] = $newPath;
                    }
                }

                $tenant->update($tenantUpdates);

                $contract->update([
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'] ?? null,
                    'deposit_amount' => $validated['deposit_amount'],
                    'agreed_rent' => $validated['agreed_rent'],
                    'occupants_count' => $validated['occupants_count'],
                    'notes' => $validated['notes'] ?? null,
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach (array_unique($oldFiles) as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', 'បានកែប្រែព័ត៌មានអ្នកជួល និងកិច្ចសន្យាដោយជោគជ័យ (Contract updated successfully).');
    }

    /**
     * @param  array<int, string>  $storedFiles
     */
    private function storeTenantPhoto(UploadedFile $file, string $directory, array &$storedFiles): string
    {
        $path = $file->store($directory, 'public');

        if (! $path) {
            throw new RuntimeException("Unable to store uploaded tenant file in [{$directory}].");
        }

        $storedFiles[] = $path;

        return $path;
    }

    public function checkout(Contract $contract): RedirectResponse
    {
        if ($contract->invoices()->where('payment_status', 'unpaid')->exists()) {
            return back()
                ->with('error', 'មិនអាចបញ្ចប់កិច្ចសន្យាបានទេ ព្រោះអ្នកជួលនៅជំពាក់វិក្កយបត្រ (Cannot checkout with unpaid invoices).');
        }

        DB::transaction(function () use ($contract): void {
            $contract->update([
                'status' => 'ended',
                'end_date' => now()->toDateString(),
            ]);
            $contract->room()->update(['status' => 'available']);
        });

        return redirect()
            ->route('contracts.show', $contract)
            ->with('success', 'បានបញ្ចប់កិច្ចសន្យា និង Check-out ដោយជោគជ័យ (Check-out completed successfully).');
    }
}
