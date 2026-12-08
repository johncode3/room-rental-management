@extends('layouts.app')

@section('content')
<style>
    .khqr-image-frame {
        width: 300px;
    }

    .khqr-image {
        display: block;
        width: 100%;
        max-height: 440px;
        object-fit: contain;
    }

    @media print {
        aside, header, .no-print { display: none !important; }
        html, body, .flex.h-screen, .flex-1, main { height: auto !important; overflow: visible !important; }
        main { padding: 0 !important; background: #fff !important; }
        .invoice-paper { max-width: none !important; border: 0 !important; box-shadow: none !important; padding: 0 !important; font-size: 9pt; line-height: 1.25; }
        .invoice-heading { padding-bottom: 3mm !important; }
        .invoice-parties { padding-top: 3mm !important; padding-bottom: 3mm !important; }
        .invoice-breakdown { padding-top: 3mm !important; padding-bottom: 3mm !important; }
        .invoice-breakdown h2 { margin-bottom: 2mm !important; }
        .invoice-breakdown th, .invoice-breakdown td { padding: 1.5mm 2mm !important; }
        .invoice-breakdown tr { break-inside: avoid; }
        .khqr-payment-card { break-inside: avoid; padding: 2mm !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .khqr-payment-card > div { gap: 3mm !important; }
        .khqr-image-frame { width: 55mm !important; }
        .khqr-image { max-height: 84mm; }
        .invoice-footer { margin-top: 3mm !important; padding-top: 2mm !important; }
        .payment-history { display: none !important; }
        @page { size: A4; margin: 8mm; }
    }
</style>

<div class="mx-auto max-w-3xl">
    @if (session('success'))
        <div class="no-print mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="no-print mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="no-print mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('invoices.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Invoices</a>
        <div class="flex gap-2">
            @if ($invoice->payment_status === 'unpaid' && auth()->user()->role === 'admin')
                <a href="{{ route('invoices.edit', $invoice) }}" class="rounded-lg border border-indigo-300 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                    <i class="fa-solid fa-pen-to-square mr-2"></i> Edit Bill
                </a>
            @endif
            <button type="button" id="download-invoice-png" data-filename="invoice-{{ $invoice->id }}.png" class="rounded-lg border border-indigo-300 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                <i class="fa-solid fa-image mr-2"></i> Download PNG
            </button>
            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                <i class="fa-solid fa-print mr-2"></i> Print Invoice
            </button>
        </div>
    </div>
    <p id="invoice-png-status" class="no-print mb-3 text-right text-sm text-gray-600" role="status" aria-live="polite"></p>

    <article id="invoice-paper" class="invoice-paper rounded-xl border border-gray-200 bg-white p-8 shadow-sm sm:p-10">
        <div class="invoice-heading flex flex-col justify-between gap-5 border-b-2 border-indigo-600 pb-6 sm:flex-row sm:items-start">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">Room Rental Management</p>
                <h1 class="mt-2 font-khmer text-2xl font-bold text-gray-900">វិក្កយបត្របង់ប្រាក់បន្ទប់ជួល</h1>
                <p class="mt-1 text-sm text-gray-500">Rental Room Payment Invoice</p>
            </div>
            <div class="sm:text-right">
                <p class="text-lg font-bold text-gray-900">Invoice #{{ str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT) }}</p>
                <p class="mt-1 text-sm text-gray-600">ថ្ងៃចេញ / Date: {{ $invoice->invoice_date->format('d/m/Y') }}</p>
                @if ($invoice->payment_status === 'paid')
                    <span class="mt-2 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">បង់រួច / PAID</span>
                @else
                    <span class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">មិនទាន់បង់ / UNPAID</span>
                @endif
            </div>
        </div>

        <div class="invoice-parties grid gap-5 border-b border-gray-200 py-6 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">អ្នកជួល / Tenant</p>
                <p class="mt-1 font-khmer text-lg font-bold text-gray-900">{{ $invoice->contract->tenant->full_name }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $invoice->contract->tenant->phone }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">បន្ទប់ / Room</p>
                <p class="mt-1 text-lg font-bold text-gray-900">{{ $invoice->contract->room->room_number }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $invoice->contract->room->roomType->type_name }}</p>
            </div>
        </div>

        <div class="invoice-breakdown py-6">
            <h2 class="mb-4 font-khmer text-base font-bold text-gray-900">ព័ត៌មានលម្អិត / Bill Details</h2>
            <div class="overflow-hidden rounded-lg border border-gray-200">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-600">
                        <tr><th class="px-4 py-3">Item</th><th class="px-4 py-3 text-right">Calculation</th><th class="px-4 py-3 text-right">Amount (USD)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="px-4 py-3 font-khmer text-gray-800">ថ្លៃបន្ទប់ / Room Rent</td>
                            <td class="px-4 py-3 text-right text-gray-600">Monthly rent</td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($roomRent, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-khmer text-gray-800">កុងទ័រភ្លើង / Electricity</td>
                            <td class="px-4 py-3 text-right text-gray-600">
                                <span class="font-khmer">ចាស់ → ថ្មី</span> {{ number_format($reading->old_electric, 2) }} → {{ number_format($reading->new_electric, 2) }}
                                = {{ number_format($reading->new_electric - $reading->old_electric, 2) }} × ${{ number_format($electricRate, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($electricCost, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-khmer text-gray-800">កុងទ័រទឹក / Water</td>
                            <td class="px-4 py-3 text-right text-gray-600">
                                <span class="font-khmer">ចាស់ → ថ្មី</span> {{ number_format($reading->old_water, 2) }} → {{ number_format($reading->new_water, 2) }}
                                = {{ number_format($reading->new_water - $reading->old_water, 2) }} × ${{ number_format($waterRate, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($waterCost, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-khmer text-gray-800">ថ្លៃសំរាម/សេវា / Service Fee</td>
                            <td class="px-4 py-3 text-right text-gray-600">—</td>
                            <td class="px-4 py-3 text-right font-semibold">${{ number_format($extraFee, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-indigo-50">
                        <tr>
                            <th colspan="2" class="px-4 py-4 text-right font-khmer text-base font-bold text-indigo-900">សរុបត្រូវបង់ / Total Due</th>
                            <th class="px-4 py-4 text-right text-xl font-bold text-indigo-900">${{ number_format($invoice->total_amount, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <section class="khqr-payment-card rounded-xl border border-indigo-200 bg-indigo-50 p-5">
            <div class="flex flex-col items-center gap-5 sm:flex-row">
                <div class="khqr-image-frame flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-indigo-200 bg-white p-2">
                    @if (config('services.aba.khqr_image'))
                        <a href="{{ route('invoices.khqr-image') }}" target="_blank" rel="noopener" aria-label="Open full-size ACLEDA KHQR code">
                            <img src="{{ route('invoices.khqr-image') }}" alt="ACLEDA KHQR payment code" class="khqr-image">
                        </a>
                    @else
                        <i class="fa-solid fa-qrcode text-4xl text-indigo-500" aria-hidden="true"></i>
                        <span class="mt-2 text-[10px] font-bold uppercase tracking-wide text-indigo-700">ACLEDA KHQR</span>
                    @endif
                </div>
                <div class="text-center sm:text-left">
                    <h2 class="font-khmer text-lg font-bold text-indigo-950">បង់ប្រាក់តាម ACLEDA / KHQR</h2>
                    <p class="mt-1 text-sm text-indigo-900">Scan the merchant's KHQR code with your banking app and pay the invoice total shown above.</p>
                    @unless (config('services.aba.khqr_image'))
                        <p class="mt-2 text-xs text-indigo-700">Set ABA_KHQR_IMAGE to a merchant QR image in storage/app/public/ to enable QR scanning.</p>
                    @endunless
                </div>
            </div>
        </section>

        @if ($invoice->payments->isNotEmpty())
            <section class="payment-history mt-6 border-t border-gray-200 pt-5">
                <h2 class="font-khmer text-sm font-bold text-gray-800">ប្រវត្តិបង់ប្រាក់ / Payment Record</h2>
                @foreach ($invoice->payments as $payment)
                    <div class="mt-2 flex flex-wrap justify-between gap-2 text-sm text-gray-600">
                        <span>{{ strtoupper($payment->payment_method) }} · {{ $payment->payment_date->format('d/m/Y') }}@if ($payment->reference_note) · {{ $payment->reference_note }}@endif</span>
                        <span class="font-semibold">${{ number_format($payment->amount_paid, 2) }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($invoice->payment_status === 'unpaid')
            <section id="payment" class="no-print mt-8 border-t border-gray-200 pt-6" data-html2canvas-ignore>
                <h2 class="mb-4 font-khmer text-lg font-bold text-gray-900">បញ្ជាក់ការបង់ប្រាក់ / Confirm Payment</h2>
                <form action="{{ route('invoices.pay', $invoice) }}" method="POST" class="grid gap-4 sm:grid-cols-3">
                    @csrf
                    <div>
                        <label for="payment_method" class="mb-2 block text-sm font-semibold text-gray-700">Payment Method</label>
                        <select id="payment_method" name="payment_method" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                            <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                            <option value="khqr" @selected(old('payment_method') === 'khqr')>KHQR</option>
                        </select>
                    </div>
                    <div>
                        <label for="reference_note" class="mb-2 block text-sm font-semibold text-gray-700">Reference Note <span class="font-normal text-gray-400">(Optional)</span></label>
                        <input id="reference_note" name="reference_note" type="text" maxlength="255" value="{{ old('reference_note') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                            <i class="fa-solid fa-circle-check mr-2"></i> Confirm Payment
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <p class="invoice-footer mt-8 border-t border-gray-200 pt-4 text-center font-khmer text-xs text-gray-500">សូមអរគុណ / Thank you for your payment.</p>
    </article>
</div>
@vite('resources/js/invoice.js')
@endsection
