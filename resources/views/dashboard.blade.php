@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="mx-auto max-w-7xl">
    <div class="mb-6 flex flex-col justify-between gap-3 border-b border-gray-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ផ្ទាំងគ្រប់គ្រងទូទៅ</h1>
            <p class="mt-1 text-sm text-gray-500">ទិដ្ឋភាពសង្ខេបនៃបន្ទប់ជួល កិច្ចសន្យា និងចំណូលប្រចាំខែ</p>
        </div>
        <p class="text-sm text-gray-500">{{ now()->format('d/m/Y') }}</p>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="ស្ថិតិសង្ខេប">
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">បន្ទប់សរុប</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fa-solid fa-door-open"></i></span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $totalRooms }}</p>
            <p class="mt-1 text-xs text-gray-500">ទំនេរ: {{ $availableRooms }} | មានអ្នកជួល: {{ $occupiedRooms }}</p>
        </article>

        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">កិច្ចសន្យាកំពុងជួល</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><i class="fa-solid fa-bed"></i></span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $activeContracts }}</p>
            <p class="mt-1 text-xs text-gray-500">កិច្ចសន្យាដែលកំពុងមានសុពលភាព</p>
        </article>

        @if ($isAdmin)
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">ចំណូលខែនេះ (បានបង់)</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><i class="fa-solid fa-sack-dollar"></i></span>
                </div>
                <p class="mt-3 text-3xl font-bold text-gray-900">${{ number_format($monthlyPaidRevenue, 2) }}</p>
            </article>
        @endif

        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">វិក្កយបត្រមិនទាន់បង់</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-50 text-rose-600"><i class="fa-solid fa-file-invoice-dollar"></i></span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $unpaidInvoiceCount }}</p>
            <p class="mt-1 text-xs text-gray-500">ចំនួនវិក្កយបត្រដែលត្រូវប្រមូលប្រាក់</p>
        </article>
    </section>

    <div class="mt-7 grid gap-6 {{ auth()->user()->role === 'admin' ? 'xl:grid-cols-2' : 'xl:grid-cols-1' }}">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-start justify-between">
                <div>
                    <h2 class="font-bold text-gray-900">ស្ថានភាពបន្ទប់បច្ចុប្បន្ន</h2>
                </div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
            <div class="relative mx-auto h-64 max-w-md">
                <canvas id="roomStatusChart" aria-label="ស្ថានភាពបន្ទប់បច្ចុប្បន្ន"></canvas>
            </div>
        </section>

        @if (auth()->user()->role === 'admin')
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <h2 class="font-bold text-gray-900">ស្ថិតិចំណូលប្រចាំខែ ($)</h2>
                        <p class="text-xs text-gray-500">បានបង់ និងមិនទាន់បង់ · ៦ ខែចុងក្រោយ</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><i class="fa-solid fa-chart-column"></i></span>
                </div>
                <div class="relative h-64">
                    <canvas id="monthlyIncomeChart" aria-label="ស្ថិតិចំណូលប្រចាំខែ"></canvas>
                </div>
            </section>
        @endif
    </div>

    <div class="mt-7 grid gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-gray-900">វិក្កយបត្រមិនទាន់បង់ (ត្រូវប្រមូលប្រាក់)</h2>
                </div>
                <a href="{{ route('invoices.index', ['status' => 'unpaid']) }}" class="text-xs font-semibold text-indigo-700 hover:text-indigo-900">មើលទាំងអស់ <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3">បន្ទប់</th>
                            <th class="px-5 py-3">អ្នកជួល</th>
                            <th class="px-5 py-3">ថ្ងៃផុតកំណត់</th>
                            @if ($isAdmin)<th class="px-5 py-3 text-right">ទឹកប្រាក់</th>@endif
                            <th class="px-5 py-3 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($unpaidInvoices as $invoice)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 font-semibold text-gray-800">{{ $invoice->contract?->room?->room_number ?? 'N/A' }}</td>
                                <td class="px-5 py-3 text-gray-700">{{ $invoice->contract?->tenant?->full_name ?? 'N/A' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-gray-700">{{ $invoice->invoice_date->copy()->endOfMonth()->format('d/m/Y') }}</td>
                                @if ($isAdmin)<td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-gray-800">${{ number_format($invoice->total_amount, 2) }}</td>@endif
                                <td class="px-5 py-3 text-right"><a href="{{ route('invoices.show', $invoice) }}#payment" class="inline-flex items-center rounded-md bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">មើល / បង់ប្រាក់</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isAdmin ? 5 : 4 }}" class="px-5 py-8 text-center text-sm text-gray-500">មិនមានវិក្កយបត្រជំពាក់ទេ 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-gray-900">កិច្ចសន្យាជិតផុតកំណត់ (ក្នុង ៣០ ថ្ងៃ)</h2>
                </div>
                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">{{ $expiringContracts->count() }} កិច្ចសន្យា</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr><th class="px-5 py-3">បន្ទប់</th><th class="px-5 py-3">អ្នកជួល</th><th class="px-5 py-3">ថ្ងៃផុតកំណត់</th><th class="px-5 py-3 text-right">សកម្មភាព</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($expiringContracts as $contract)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-gray-800">{{ $contract->room->room_number }}</td>
                                <td class="px-5 py-3 text-gray-700">{{ $contract->tenant->full_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-gray-700">{{ $contract->end_date->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('contracts.show', $contract) }}" class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">ពិនិត្យមើល</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-gray-500">មិនមានកិច្ចសន្យាជិតផុតកំណត់ទេ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        Chart.defaults.font.family = "'Kantumruy Pro', sans-serif";

        new Chart(document.getElementById('roomStatusChart'), {
            type: 'doughnut',
            data: {
                labels: ['ទំនេរ', 'មានអ្នកជួល', 'កំពុងជួសជុល'],
                datasets: [{
                    data: @json([$availableRooms, $occupiedRooms, $maintenanceRooms]),
                    backgroundColor: ['#10b981', '#6366f1', '#f59e0b'],
                    borderColor: '#ffffff',
                    borderWidth: 4,
                    hoverOffset: 8,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    title: {
                        display: true,
                        text: 'ស្ថានភាពបន្ទប់បច្ចុប្បន្ន',
                    },
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyle: 'circle', padding: 18 },
                    },
                },
            },
        });

        @if (auth()->user()->role === 'admin')
            new Chart(document.getElementById('monthlyIncomeChart'), {
                type: 'bar',
                data: {
                    labels: @json($monthlyIncomeLabels),
                    datasets: [
                        {
                            label: 'បានបង់',
                            data: @json($monthlyPaidTotals),
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                            maxBarThickness: 36,
                        },
                        {
                            label: 'មិនទាន់បង់',
                            data: @json($monthlyUnpaidTotals),
                            backgroundColor: '#f59e0b',
                            borderRadius: 6,
                            maxBarThickness: 36,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'ស្ថិតិចំណូលប្រចាំខែ ($)',
                        },
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, pointStyle: 'circle', padding: 18 },
                        },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: { callback: (value) => `$${value}` },
                        },
                    },
                },
            });
        @endif
    });
</script>
@endsection
