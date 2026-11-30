@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">កត់កុងទ័រ និងចេញវិក្កយបត្រ / New Utility Bill</h1>
            <p class="mt-1 text-sm text-gray-500">Enter current readings to calculate and create an invoice.</p>
        </div>
        <a href="{{ route('invoices.index') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50" title="Back to Invoices" aria-label="Back to Invoices">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-semibold">សូមពិនិត្យព័ត៌មានខាងក្រោម / Please correct the following:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($contracts->isEmpty())
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
            មិនមានកិច្ចសន្យាសកម្មទេ / There are no active contracts to bill.
        </div>
    @endif

    <form action="{{ route('invoices.store') }}" method="POST" class="space-y-6">
        @csrf
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">កិច្ចសន្យា និងកុងទ័រ / Contract &amp; Meter Readings</h2>
            <label for="contract_id" class="mb-2 block text-sm font-semibold text-gray-700">កិច្ចសន្យាសកម្ម / Active Contract</label>
            <select id="contract_id" name="contract_id" required @disabled($contracts->isEmpty()) class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                <option value="">Select an active contract</option>
                @foreach ($contracts as $contract)
                    @php
                        $latestReading = $contract->meterReadings->first();
                        $previousElectric = $latestReading?->new_electric ?? 0;
                        $previousWater = $latestReading?->new_water ?? 0;
                        $roomRent = $contract->agreed_rent ?? $contract->room->roomType->base_price;
                        $billedMonths = $contract->invoices
                            ->map(fn ($invoice) => $invoice->invoice_date->format('Y-m'))
                            ->unique()
                            ->values();
                        $selectedMonth = substr(old('reading_date', now()->toDateString()), 0, 7);
                        $alreadyBilled = $billedMonths->contains($selectedMonth);
                        $optionLabel = 'Room ' . $contract->room->room_number . ' — ' . $contract->tenant->full_name . ' — $' . number_format($roomRent, 2) . '/mo';
                    @endphp
                    <option value="{{ $contract->id }}"
                        data-label="{{ $optionLabel }}"
                        data-billed-months="{{ $billedMonths->implode(',') }}"
                        data-room="Room {{ $contract->room->room_number }}"
                        data-tenant="{{ $contract->tenant->full_name }}"
                        data-rent="{{ $roomRent }}"
                        data-electric="{{ $previousElectric }}"
                        data-water="{{ $previousWater }}"
                        @disabled($alreadyBilled)
                        @selected(old('contract_id') == $contract->id && ! $alreadyBilled)>
                        {{ $optionLabel }}@if ($alreadyBilled) — Already billed this month @endif
                    </option>
                @endforeach
            </select>
            @error('contract_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-gray-500">A contract with an invoice for the selected month remains visible but cannot be billed again.</p>

            <div id="contract-summary" class="mt-4 hidden rounded-lg bg-gray-50 p-4 text-sm">
                <p class="font-semibold text-gray-800"><span id="summary-room"></span> · <span id="summary-tenant"></span></p>
                <p class="mt-1 text-gray-600">ថ្លៃបន្ទប់ / Room rent: <strong id="summary-rent"></strong> USD</p>
            </div>

            <div class="mt-5 grid gap-5 md:grid-cols-3">
                <div>
                    <label for="reading_date" class="mb-2 block text-sm font-semibold text-gray-700">ថ្ងៃកត់កុងទ័រ / Billing Date</label>
                    <input id="reading_date" name="reading_date" type="date" value="{{ old('reading_date', now()->toDateString()) }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('reading_date')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-gray-700" for="new_electric">លេខកុងទ័រភ្លើងថ្មី / New Electric (kWh)</label>
                    <p class="mb-1 text-xs text-gray-500">ចាស់ / Previous: <strong id="old-electric-display">0.00</strong></p>
                    <input id="new_electric" name="new_electric" type="number" min="0" step="0.01" value="{{ old('new_electric') }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('new_electric')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-gray-700" for="new_water">លេខកុងទ័រទឹកថ្មី / New Water (m³)</label>
                    <p class="mb-1 text-xs text-gray-500">ចាស់ / Previous: <strong id="old-water-display">0.00</strong></p>
                    <input id="new_water" name="new_water" type="number" min="0" step="0.01" value="{{ old('new_water') }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('new_water')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">តម្លៃ និងសរុប / Rates &amp; Bill Preview</h2>
            <div class="grid gap-5 md:grid-cols-3">
                <div>
                    <label for="electric_rate" class="mb-2 block text-sm font-semibold text-gray-700">តម្លៃភ្លើង / Electric Rate (USD/kWh)</label>
                    <input id="electric_rate" name="electric_rate" type="number" min="0" step="0.01" value="{{ old('electric_rate', '0.25') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('electric_rate')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="water_rate" class="mb-2 block text-sm font-semibold text-gray-700">តម្លៃទឹក / Water Rate (USD/m³)</label>
                    <input id="water_rate" name="water_rate" type="number" min="0" step="0.01" value="{{ old('water_rate', '0.50') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('water_rate')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="extra_fee" class="mb-2 block text-sm font-semibold text-gray-700">ថ្លៃសំរាម/សេវា / Extra Fee (USD)</label>
                    <input id="extra_fee" name="extra_fee" type="number" min="0" step="0.01" value="{{ old('extra_fee', '0.00') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('extra_fee')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-6 flex items-center justify-between rounded-lg bg-indigo-50 px-5 py-4">
                <span class="font-semibold text-indigo-900">សរុប / Estimated Total</span>
                <strong id="total-preview" class="text-2xl text-indigo-900">$0.00</strong>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('invoices.index') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700" @disabled($contracts->isEmpty())>
                បង្កើតវិក្កយបត្រ / Create Invoice
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const contractSelect = document.getElementById('contract_id');
        const readingDate = document.getElementById('reading_date');
        const summary = document.getElementById('contract-summary');
        const electric = document.getElementById('new_electric');
        const water = document.getElementById('new_water');
        const electricRate = document.getElementById('electric_rate');
        const waterRate = document.getElementById('water_rate');
        const extraFee = document.getElementById('extra_fee');
        let roomRent = 0;
        let oldElectric = 0;
        let oldWater = 0;

        const number = (input) => {
            const value = Number.parseFloat(input.value);
            return Number.isFinite(value) ? value : 0;
        };
        const money = (value) => `$${value.toFixed(2)}`;

        const updateTotal = () => {
            const electricUsage = Math.max(0, number(electric) - oldElectric);
            const waterUsage = Math.max(0, number(water) - oldWater);
            const total = roomRent + electricUsage * number(electricRate) + waterUsage * number(waterRate) + number(extraFee);
            document.getElementById('total-preview').textContent = money(total);
        };

        const updateContract = () => {
            const option = contractSelect.selectedOptions[0];
            if (!option || !option.value) {
                summary.classList.add('hidden');
                roomRent = 0;
                oldElectric = 0;
                oldWater = 0;
            } else {
                roomRent = Number.parseFloat(option.dataset.rent) || 0;
                oldElectric = Number.parseFloat(option.dataset.electric) || 0;
                oldWater = Number.parseFloat(option.dataset.water) || 0;
                document.getElementById('summary-room').textContent = option.dataset.room;
                document.getElementById('summary-tenant').textContent = option.dataset.tenant;
                document.getElementById('summary-rent').textContent = money(roomRent);
                document.getElementById('old-electric-display').textContent = oldElectric.toFixed(2);
                document.getElementById('old-water-display').textContent = oldWater.toFixed(2);
                summary.classList.remove('hidden');
            }
            updateTotal();
        };

        const updateContractAvailability = () => {
            const selectedMonth = readingDate.value.slice(0, 7);
            let clearSelection = false;

            Array.from(contractSelect.options).forEach((option) => {
                if (!option.value) {
                    return;
                }

                const billedMonths = option.dataset.billedMonths
                    ? option.dataset.billedMonths.split(',')
                    : [];
                const alreadyBilled = selectedMonth !== '' && billedMonths.includes(selectedMonth);

                option.disabled = alreadyBilled;
                option.textContent = option.dataset.label + (alreadyBilled ? ' — Already billed this month' : '');

                if (alreadyBilled && option.selected) {
                    clearSelection = true;
                }
            });

            if (clearSelection) {
                contractSelect.value = '';
            }

            updateContract();
        };

        [electric, water, electricRate, waterRate, extraFee].forEach((input) => input.addEventListener('input', updateTotal));
        contractSelect.addEventListener('change', updateContract);
        readingDate.addEventListener('change', updateContractAvailability);
        readingDate.addEventListener('input', updateContractAvailability);
        updateContractAvailability();
    });
</script>
@endsection
