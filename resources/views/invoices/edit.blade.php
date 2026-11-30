@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">កែប្រែវិក្កយបត្រ / Edit Invoice #{{ $invoice->id }}</h1>
            <p class="mt-1 text-sm text-gray-500">Update bill charges before recording payment.</p>
        </div>
        <a href="{{ route('invoices.show', $invoice) }}" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50" title="Back to Invoice" aria-label="Back to Invoice">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <p class="font-semibold text-gray-900">Room {{ $invoice->contract->room->room_number }} · {{ $invoice->contract->tenant->full_name }}</p>
        <p class="mt-1 text-sm text-gray-500">Invoice date: {{ $invoice->invoice_date->format('d/m/Y') }}</p>
        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <p class="rounded-lg bg-gray-50 p-3">Electric: {{ number_format($invoice->meterReading->old_electric, 2) }} → {{ number_format($invoice->meterReading->new_electric, 2) }} ({{ number_format($invoice->meterReading->new_electric - $invoice->meterReading->old_electric, 2) }} kWh)</p>
            <p class="rounded-lg bg-gray-50 p-3">Water: {{ number_format($invoice->meterReading->old_water, 2) }} → {{ number_format($invoice->meterReading->new_water, 2) }} ({{ number_format($invoice->meterReading->new_water - $invoice->meterReading->old_water, 2) }} m³)</p>
        </div>
        <p class="mt-3 text-xs text-gray-500">Meter readings are fixed to preserve the next billing period's opening readings.</p>
    </div>

    <form action="{{ route('invoices.update', $invoice) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-900">កែប្រែតម្លៃ / Adjust Charges</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="room_rent" class="mb-2 block text-sm font-semibold text-gray-700">Room Rent (USD)</label>
                    <input id="room_rent" name="room_rent" type="number" min="0" step="0.01" value="{{ old('room_rent', number_format($roomRent, 2, '.', '')) }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('room_rent')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="extra_fee" class="mb-2 block text-sm font-semibold text-gray-700">Garbage / Service Fee (USD)</label>
                    <input id="extra_fee" name="extra_fee" type="number" min="0" step="0.01" value="{{ old('extra_fee', number_format($extraFee, 2, '.', '')) }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('extra_fee')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="electric_rate" class="mb-2 block text-sm font-semibold text-gray-700">Electric Rate (USD/kWh)</label>
                    <input id="electric_rate" name="electric_rate" type="number" min="0" step="0.01" value="{{ old('electric_rate', number_format($electricRate, 2, '.', '')) }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('electric_rate')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="water_rate" class="mb-2 block text-sm font-semibold text-gray-700">Water Rate (USD/m³)</label>
                    <input id="water_rate" name="water_rate" type="number" min="0" step="0.01" value="{{ old('water_rate', number_format($waterRate, 2, '.', '')) }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    @error('water_rate')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-6 flex items-center justify-between rounded-lg bg-indigo-50 px-5 py-4">
                <span class="font-semibold text-indigo-900">Updated Total</span>
                <strong id="total-preview" class="text-2xl text-indigo-900">${{ number_format($invoice->total_amount, 2) }}</strong>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('invoices.show', $invoice) }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save Invoice</button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fields = ['room_rent', 'electric_rate', 'water_rate', 'extra_fee']
            .map((id) => document.getElementById(id));
        const electricUsage = {{ (float) $invoice->meterReading->new_electric - (float) $invoice->meterReading->old_electric }};
        const waterUsage = {{ (float) $invoice->meterReading->new_water - (float) $invoice->meterReading->old_water }};

        const updateTotal = () => {
            const values = fields.map((field) => Number.parseFloat(field.value) || 0);
            const total = values[0] + electricUsage * values[1] + waterUsage * values[2] + values[3];
            document.getElementById('total-preview').textContent = `$${total.toFixed(2)}`;
        };

        fields.forEach((field) => field.addEventListener('input', updateTotal));
        updateTotal();
    });
</script>
@endsection
