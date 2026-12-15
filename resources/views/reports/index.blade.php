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
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">ផ្ទាំងម្ចាស់ / Owner Workspace</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">របាយការណ៍ហិរញ្ញវត្ថុ (Financial Reports)</h1>
            <p class="mt-1 text-sm text-gray-500">សង្ខេបចំណូលពីថ្លៃបន្ទប់ ភ្លើង និងទឹកប្រចាំខែ</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('invoices.export') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                <i class="fa-solid fa-file-csv mr-2"></i> ទាញជា Excel (.csv)
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
                <i class="fa-solid fa-print mr-2"></i> បោះពុម្ពរបាយការណ៍ (Print)
            </button>
        </div>
    </div>

    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm no-print">
        <form id="report-filter-form" action="{{ route('reports.index') }}" method="GET" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="w-full sm:max-w-xs">
                <label for="period" class="mb-2 block text-sm font-semibold text-gray-700">រយៈពេលរបាយការណ៍ (Report Period)</label>
                <select id="period" name="period" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                    <option value="month" @selected($period === 'month')>ប្រចាំខែ (Monthly)</option>
                    <option value="all" @selected($period === 'all')>ទាំងអស់ (All Time)</option>
                </select>
            </div>
            <div id="month-year-fields" class="grid flex-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="month" class="mb-2 block text-sm font-semibold text-gray-700">ខែ (Month)</label>
                    <select id="month" name="month" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        @foreach (range(1, 12) as $monthOption)
                            <option value="{{ $monthOption }}" @selected($month === $monthOption)>ខែ {{ str_pad((string) $monthOption, 2, '0', STR_PAD_LEFT) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="year" class="mb-2 block text-sm font-semibold text-gray-700">ឆ្នាំ (Year)</label>
                    <select id="year" name="year" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </section>

    <div class="mb-5 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ $period === 'all' ? 'សង្ខេបគ្រប់ពេលវេលា (All Time Summary)' : 'សង្ខេបប្រចាំខែ '.$month.'/'.$year.' (Monthly Summary)' }}</h2>
            <p class="text-sm text-gray-500">ចំនួនទឹកប្រាក់គិតតាមវិក្កយបត្រដែលបានចេញក្នុងរយៈពេលដែលបានជ្រើសរើស។</p>
        </div>
        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $period === 'all' ? 'ទាំងអស់ (All Time)' : 'របាយការណ៍ប្រចាំខែ (Monthly Report)' }}</span>
    </div>

    <section class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="សរុបរបាយការណ៍ហិរញ្ញវត្ថុ (Financial report totals)">
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">ចំណូលថ្លៃបន្ទប់សុទ្ធ (Room Rent Income)</p>
            <p class="mt-3 text-2xl font-bold text-slate-900">${{ number_format((float) $totals->room_rent_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">ចំណូលថ្លៃជួលបន្ទប់</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">ប្រាក់ភ្លើងប្រមូលបាន (សម្រាប់បង់ EDC)</p>
            <p class="mt-3 text-2xl font-bold text-amber-700">${{ number_format((float) $totals->electricity_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">ចំណូលពីការប្រើប្រាស់ភ្លើង</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">ប្រាក់ទឹកប្រមូលបាន (រដ្ឋាករទឹក)</p>
            <p class="mt-3 text-2xl font-bold text-sky-700">${{ number_format((float) $totals->water_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">ចំណូលពីការប្រើប្រាស់ទឹក</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">សេវាបន្ថែម (សំរាម / WiFi)</p>
            <p class="mt-3 text-2xl font-bold text-violet-700">${{ number_format((float) $totals->extra_fees_total, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">ថ្លៃសំរាម និងសេវាកម្មផ្សេងៗ</p>
        </article>
        <article class="rounded-xl border border-gray-200 bg-slate-900 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-300">សាច់ប្រាក់ប្រមូលបានសរុប (Rent + Utilities)</p>
            <div class="mt-3 flex items-baseline justify-between gap-3">
                <div>
                    <p class="text-xl font-bold text-emerald-300">${{ number_format($totalCollected, 2) }}</p>
                    <p class="text-[11px] text-slate-300">ចំណូលប្រមូលបាន</p>
                </div>
                <div class="text-right">
                    <p class="text-xl font-bold text-amber-300">${{ number_format($totalUnpaid, 2) }}</p>
                    <p class="text-[11px] text-slate-300">ទឹកប្រាក់មិនទាន់បង់ (Unpaid)</p>
                </div>
            </div>
        </article>
    </section>
    <p class="mb-7 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900">
        សម្គាល់៖ ថ្លៃទឹក ភ្លើង និងសេវាផ្សេងៗ ជាប្រាក់ប្រមូលបន្តសម្រាប់ទូទាត់ឱ្យក្រុមហ៊ុនផ្គត់ផ្គង់ ចំណែកថ្លៃបន្ទប់ជាចំណូលសុទ្ធរបស់ម្ចាស់ផ្ទះ។
    </p>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-gray-900">សេចក្តីសង្ខេបវិក្កយបត្រលម្អិត (Itemized Invoice Summary)</h2>
                <p class="text-xs text-gray-500">វិក្កយបត្រចំនួន {{ $invoices->total() }} ក្នុងរបាយការណ៍នេះ</p>
            </div>
            <span class="hidden text-xs font-medium text-gray-500 sm:inline">ទឹកប្រាក់ទាំងអស់គិតជា USD</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">លេខវិក្កយបត្រ</th>
                        <th class="px-4 py-3">បន្ទប់ &amp; អ្នកជួល</th>
                        <th class="px-4 py-3">កាលបរិច្ឆេទ</th>
                        <th class="px-4 py-3 text-right">ថ្លៃបន្ទប់</th>
                        <th class="px-4 py-3 text-right">ភ្លើង</th>
                        <th class="px-4 py-3 text-right">ទឹក</th>
                        <th class="px-4 py-3 text-right">សេវាបន្ថែម</th>
                        <th class="px-4 py-3 text-right">សរុប</th>
                        <th class="px-4 py-3">ស្ថានភាព</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-gray-800">#{{ $invoice->id }}</td>
                            <td class="px-4 py-3"><span class="font-semibold text-gray-800">{{ $invoice->contract->room->room_number }}</span><span class="block text-xs text-gray-500">{{ $invoice->contract->tenant->full_name }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $invoice->invoice_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_room_rent, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_electric_cost, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_water_cost, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">${{ number_format($invoice->report_extra_fee, 2) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-gray-900">${{ number_format($invoice->total_amount, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $invoice->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $invoice->payment_status === 'paid' ? 'បង់រួច' : 'មិនទាន់បង់' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-12 text-center text-gray-500">មិនមានវិក្កយបត្រក្នុងរយៈពេលនេះទេ។</td></tr>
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
        const filterForm = document.getElementById('report-filter-form');
        const updatePeriodFields = () => {
            monthYearFields.classList.toggle('hidden', period.value === 'all');
        };

        period.addEventListener('change', updatePeriodFields);
        period.addEventListener('change', () => filterForm.requestSubmit());
        document.getElementById('month').addEventListener('change', () => filterForm.requestSubmit());
        document.getElementById('year').addEventListener('change', () => filterForm.requestSubmit());
        updatePeriodFields();
    });
</script>
@endsection
