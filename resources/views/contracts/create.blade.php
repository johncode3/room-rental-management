@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">{{ session('error') }}</div>
    @endif

    <div class="mb-6 flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ចុះកិច្ចសន្យាជួលថ្មី / New Check-In</h1>
            <p class="mt-1 text-sm text-gray-500">Select an available room and enter tenant and contract details.</p>
        </div>
        <a href="{{ route('contracts.index') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50" title="Back to Contracts" aria-label="Back to Contracts">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
    </div>

    @if ($rooms->isEmpty())
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
            មិនមានបន្ទប់ទំនេរទេ / There are no available rooms for check-in.
        </div>
    @endif

    <form action="{{ route('contracts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <label for="existing_tenant_id" class="mb-2 block text-sm font-semibold text-gray-700">
                អ្នកជួលចាស់ / Returning Tenant <span class="font-normal text-gray-400">(Leave blank if new)</span>
            </label>
            <select id="existing_tenant_id" name="existing_tenant_id" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                <option value="">New tenant</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected(old('existing_tenant_id') == $tenant->id)>
                        {{ $tenant->full_name }} — {{ $tenant->phone }}
                    </option>
                @endforeach
            </select>
            @error('existing_tenant_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">ជ្រើសរើសបន្ទប់ / Select a Room</h2>
            <label for="room_id" class="mb-2 block text-sm font-semibold text-gray-700">បន្ទប់ទំនេរ / Available Room</label>
            <select id="room_id" name="room_id" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required @disabled($rooms->isEmpty())>
                <option value="">Select an available room</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}"
                        data-base-price="{{ $room->roomType->base_price }}"
                        data-previous-electric="{{ $room->previous_electric !== null ? number_format((float) $room->previous_electric, 2, '.', '') : '' }}"
                        data-previous-water="{{ $room->previous_water !== null ? number_format((float) $room->previous_water, 2, '.', '') : '' }}"
                        @selected(old('room_id') == $room->id)>
                        Room {{ $room->room_number }} — {{ $room->roomType->type_name }} — ${{ number_format($room->roomType->base_price, 2) }}/month
                    </option>
                @endforeach
            </select>
            @error('room_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <div id="room-meter-reference" class="mt-4 hidden rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm">
                <p class="font-semibold text-sky-900">Previous saved meter readings / លេខកុងទ័រចុងក្រោយដែលបានកត់ត្រា</p>
                <p class="mt-1 text-sky-800">
                    Electric: <strong id="previous-electric-display">—</strong>
                    <span class="mx-2">|</span>
                    Water: <strong id="previous-water-display">—</strong>
                </p>
                <p class="mt-1 text-xs text-sky-700">Selecting a room fills its last saved readings below. Check the physical meters and adjust if needed.</p>
            </div>
        </section>

        <section id="new-tenant-fields" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm {{ old('existing_tenant_id') ? 'hidden' : '' }}">
            <h2 class="mb-5 text-lg font-bold text-gray-900">ព័ត៌មានអ្នកជួល / Tenant Details</h2>
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="full_name" class="mb-2 block text-sm font-semibold text-gray-700">ឈ្មោះពេញ / Full Name</label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" @required(! old('existing_tenant_id')) @disabled(old('existing_tenant_id'))>
                    @error('full_name')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="mb-2 block text-sm font-semibold text-gray-700">លេខទូរស័ព្ទ / Phone</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" @required(! old('existing_tenant_id')) @disabled(old('existing_tenant_id'))>
                    @error('phone')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="national_id" class="mb-2 block text-sm font-semibold text-gray-700">អត្តសញ្ញាណប័ណ្ណ / National ID <span class="font-normal text-gray-400">(Required for new tenants)</span></label>
                    <input id="national_id" name="national_id" type="text" value="{{ old('national_id') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" @required(! old('existing_tenant_id')) @disabled(old('existing_tenant_id'))>
                    @error('national_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="emergency_contact" class="mb-2 block text-sm font-semibold text-gray-700">ទំនាក់ទំនងបន្ទាន់ / Emergency Contact <span class="font-normal text-gray-400">(Optional)</span></label>
                    <input id="emergency_contact" name="emergency_contact" type="text" value="{{ old('emergency_contact') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" @disabled(old('existing_tenant_id'))>
                    @error('emergency_contact')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">ឯកសារអ្នកជួល / Tenant Photos</h2>
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="profile_photo" class="mb-2 block text-sm font-semibold text-gray-700">រូបថតអ្នកជួល / Tenant Face Photo</label>
                    <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700">
                    @error('profile_photo')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="id_card_photo" class="mb-2 block text-sm font-semibold text-gray-700">រូបភាពអត្តសញ្ញាណប័ណ្ណ / Passport (ID Photo)</label>
                    <input id="id_card_photo" name="id_card_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700">
                    @error('id_card_photo')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">Uploading new files for a returning tenant replaces their saved photos.</p>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">ព័ត៌មានកិច្ចសន្យា / Contract Details</h2>
            <div class="grid gap-5 md:grid-cols-6">
                <div class="md:col-span-3">
                    <label for="agreed_rent" class="mb-2 block text-sm font-semibold text-gray-700">តម្លៃជួលព្រមព្រៀង / Agreed Monthly Rent ($)</label>
                    <input id="agreed_rent" name="agreed_rent" type="number" min="0" step="0.01" value="{{ old('agreed_rent') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                    @error('agreed_rent')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-3">
                    <label for="deposit_amount" class="mb-2 block text-sm font-semibold text-gray-700">ប្រាក់កក់ / Deposit ($)</label>
                    <input id="deposit_amount" name="deposit_amount" type="number" min="0" step="0.01" value="{{ old('deposit_amount', '0.00') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                    @error('deposit_amount')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="start_date" class="mb-2 block text-sm font-semibold text-gray-700">ថ្ងៃចាប់ផ្តើម / Start Date</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', now()->toDateString()) }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                    @error('start_date')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="end_date" class="mb-2 block text-sm font-semibold text-gray-700">ថ្ងៃបញ្ចប់ / End Date <span class="font-normal text-gray-400">(Optional)</span></label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('end_date')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="occupants_count" class="mb-2 block text-sm font-semibold text-gray-700">ចំនួនអ្នកស្នាក់នៅ / Occupants Count</label>
                    <input id="occupants_count" name="occupants_count" type="number" min="1" max="20" value="{{ old('occupants_count', 1) }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                    @error('occupants_count')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-3">
                    <label for="initial_electric" class="mb-2 block text-sm font-semibold text-gray-700">លេខកុងទ័រភ្លើងដើម / Initial Electric kWh</label>
                    <div class="relative">
                        <input id="initial_electric" name="initial_electric" type="number" min="0" step="0.01" value="{{ old('initial_electric', 0) }}" placeholder="Select a room to load its last reading" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 pr-14 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                        <span class="pointer-events-none absolute inset-y-0 right-3 inline-flex items-center text-xs font-semibold text-gray-500">kWh</span>
                    </div>
                    @error('initial_electric')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-3">
                    <label for="initial_water" class="mb-2 block text-sm font-semibold text-gray-700">លេខកុងទ័រទឹកដើម / Initial Water m³</label>
                    <div class="relative">
                        <input id="initial_water" name="initial_water" type="number" min="0" step="0.01" value="{{ old('initial_water', 0) }}" placeholder="Select a room to load its last reading" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 pr-14 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" required>
                        <span class="pointer-events-none absolute inset-y-0 right-3 inline-flex items-center text-xs font-semibold text-gray-500">m³</span>
                    </div>
                    @error('initial_water')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-6">
                    <label for="notes" class="mb-2 block text-sm font-semibold text-gray-700">កំណត់សម្គាល់ / Notes <span class="font-normal text-gray-400">(e.g. Motorbike/Roommates)</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">{{ old('notes') }}</textarea>
                    @error('notes')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('contracts.index') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700" @disabled($rooms->isEmpty())>
                ចុះកិច្ចសន្យា / Complete Check-In
            </button>
        </div>
    </form>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const roomSelect = document.getElementById('room_id');
        const agreedRent = document.getElementById('agreed_rent');
        const meterReference = document.getElementById('room-meter-reference');
        const initialElectric = document.getElementById('initial_electric');
        const initialWater = document.getElementById('initial_water');
        const hasSubmittedElectric = @json(old('initial_electric') !== null);
        const hasSubmittedWater = @json(old('initial_water') !== null);

        const updateMeterReference = (selectedRoom, autoFillReadings = false) => {
            if (!selectedRoom || !selectedRoom.value) {
                if (autoFillReadings) {
                    initialElectric.value = '0.00';
                    initialWater.value = '0.00';
                }
                meterReference.classList.add('hidden');
                return;
            }

            const previousElectric = selectedRoom.dataset.previousElectric;
            const previousWater = selectedRoom.dataset.previousWater;

            if (autoFillReadings || !hasSubmittedElectric) {
                initialElectric.value = previousElectric || '0.00';
            }
            if (autoFillReadings || !hasSubmittedWater) {
                initialWater.value = previousWater || '0.00';
            }

            document.getElementById('previous-electric-display').textContent = previousElectric
                ? Number.parseFloat(previousElectric).toFixed(2)
                : 'No saved reading';
            document.getElementById('previous-water-display').textContent = previousWater
                ? Number.parseFloat(previousWater).toFixed(2)
                : 'No saved reading';
            meterReference.classList.remove('hidden');
        };

        const updateAgreedRent = (autoFillReadings = false) => {
            const selectedRoom = roomSelect.selectedOptions[0];

            if (selectedRoom && selectedRoom.dataset.basePrice && agreedRent.dataset.manuallyEdited !== 'true') {
                agreedRent.value = selectedRoom.dataset.basePrice;
            }

            updateMeterReference(selectedRoom, autoFillReadings);
        };

        agreedRent.addEventListener('input', () => {
            agreedRent.dataset.manuallyEdited = 'true';
        });
        roomSelect.addEventListener('change', () => updateAgreedRent(true));
        updateAgreedRent();

        const tenantSelect = document.getElementById('existing_tenant_id');
        const newTenantFields = document.getElementById('new-tenant-fields');
        const requiredFields = ['full_name', 'phone', 'national_id'].map((id) => document.getElementById(id));
        const tenantFields = [...newTenantFields.querySelectorAll('input')];

        const toggleNewTenantFields = () => {
            const returningTenantSelected = tenantSelect.value !== '';

            newTenantFields.classList.toggle('hidden', returningTenantSelected);
            tenantFields.forEach((field) => {
                field.disabled = returningTenantSelected;
            });
            requiredFields.forEach((field) => {
                field.required = !returningTenantSelected;
            });
        };

        tenantSelect.addEventListener('change', toggleNewTenantFields);
        toggleNewTenantFields();
    });
</script>
@endsection
