@extends('layouts.app')

@section('content')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        html, body, .flex.h-screen, .flex-1, main { height: auto !important; overflow: visible !important; }
        main { padding: 0 !important; background: #fff !important; }
        .report-paper { max-width: none !important; }
        @page { size: A4 landscape; margin: 10mm; }
    }
</style>

<div class="report-paper mx-auto max-w-7xl">
    <div class="no-print mb-6 flex flex-col justify-between gap-4 border-b border-gray-200 pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Owner workspace</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Financial Reports</h1>
            <p class="mt-1 text-sm text-gray-500">Invoice breakdown and collection summary.</p>
        </div>
        <button type="button" onclick="window.print()" class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
            <i class="fa-solid fa-print mr-2"></i> Print Report
        </button>
    </div>

    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm no-print">
        <form action="{{ route('reports.index') }}" method="GET" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="w-full sm:max-w-xs">
                <label for="period" class="mb-2 block text-sm font-semibold text-gray-700">Report period</label>
                <select id="period" name="period" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="month" @selected($period === 'month')>Month &amp; year</option>
                    <option value="all" @selected($period === 'all')>All Time</option>
                </select>
            </div>
            <div id="month-year-fields" class="grid flex-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="month" class="mb-2 block text-sm font-semibold text-gray-700">Month</label>
                    <select id="month" name="month" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        @foreach (range(1, 12) as $monthOption)
                            <option value="{{ $monthOption }}" @selected($month === $monthOption)>{{ \Illuminate\Support\Carbon::createFromDate($year, $monthOption, 1)->format('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="year" class="mb-2 block text-sm font-semibold text-gray-700">Year</label>
                    <select id="year" name="year" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i class="fa-solid fa-filter mr-2"></i> Apply
            </button>
        </form>
    </section>

    <div class="mb-5 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ $period === 'all' ? 'All Time Summary' : \Illuminate\Support\Carbon::createFromDate($year, $month, 1)->format('F Y').' Summary' }}</h2>
            <p class="text-sm text-gray-500">Amounts are based on invoices issued in the selected period.</p>
        </div>
        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $period === 'all' ? 'All Time' : 'MONTHLY REPORT' }}</span>
    </div>

    <section class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Financial report totals">
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Room Rent</p>
            <p class="mt-3 text-2xl font-bold text-slate-900">${{ number_format((float) $totals->room_rent_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Billed rent</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Electricity Revenue</p>
            <p class="mt-3 text-2xl font-bold text-amber-700">${{ number_format((float) $totals->electricity_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Billed electricity usage</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Water Revenue</p>
            <p class="mt-3 text-2xl font-bold text-sky-700">${{ number_format((float) $totals->water_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Billed water usage</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Extra Fees</p>
            <p class="mt-3 text-2xl font-bold text-violet-700">${{ number_format((float) $totals->extra_fees_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Garbage &amp; service</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-slate-900 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-300">Collected vs Unpaid</p>
            <div class="mt-3 flex items-baseline justify-between gap-3">
                <div>
                    <p class="text-xl font-bold text-emerald-300">${{ number_format($totalCollected, 2) }}</p>
                    <p class="text-[11px] text-slate-300">Collected</p>
                </div>
                <div class="text-right">
                    <p class="text-xl font-bold text-amber-300">${{ number_format($totalUnpaid, 2) }}</p>
                    <p class="text-[11px] text-slate-300">Unpaid</p>
                </div>
            </div>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-gray-900">Itemized Invoice Summary</h2>
                <p class="text-xs text-gray-500">{{ $invoices->total() }} invoices in this report</p>
            </div>
            <span class="hidden text-xs font-medium text-gray-500 sm:inline">All amounts in USD</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Invoice / Date</th>
                        <th class="px-4 py-3">Room &amp; Tenant</th>
                        <th class="px-4 py-3 text-right">Room Rent</th>
                        <th class="px-4 py-3 text-right">Electricity</th>
                        <th class="px-4 py-3 text-right">Water</th>
                        <th class="px-4 py-3 text-right">Extra Fees</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-gray-800">#{{ $invoice->id }}<span class="block text-xs font-normal text-gray-500">{{ $invoice->invoice_date->format('d/m/Y') }}</span></td>
                            <td class="px-4 py-3"><span class="font-semibold text-gray-800">{{ $invoice->contract->room->room_number }}</span><span class="block text-xs text-gray-500">{{ $invoice->contract->tenant->full_name }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_room_rent, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_electric_cost, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_water_cost, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_extra_fee, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-gray-900">${{ number_format($invoice->total_amount, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $invoice->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $invoice->payment_status === 'paid' ? 'Paid' : 'Unpaid' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-gray-500">No invoices found for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="no-print border-t border-gray-100 px-4 py-3">{{ $invoices->links() }}</div>
        @endif
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const period = document.getElementById('period');
        const monthYearFields = document.getElementById('month-year-fields');
        const updatePeriodFields = () => {
            monthYearFields.classList.toggle('hidden', period.value === 'all');
        };

        period.addEventListener('change', updatePeriodFields);
        updatePeriodFields();
    });
</script>
@endsection
