@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="mx-auto max-w-7xl">
    <div class="mb-6 flex flex-col justify-between gap-3 border-b border-gray-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Executive Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">Property overview and items that need attention.</p>
        </div>
        <p class="text-sm text-gray-500">{{ now()->format('l, d F Y') }}</p>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Summary statistics">
        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">Total Rooms</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fa-solid fa-door-open"></i></span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $totalRooms }}</p>
            <p class="mt-1 text-xs text-gray-500">All registered rooms</p>
        </article>

        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">Room Occupancy</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><i class="fa-solid fa-bed"></i></span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="text-3xl font-bold text-gray-900">{{ $availableRooms }}</p>
                <p class="text-xs text-gray-500">ទំនេរ / Available</p>
            </div>
            <p class="mt-1 text-sm text-gray-600"><span class="font-semibold text-blue-700">{{ $occupiedRooms }}</span> មានអ្នកជួល / Occupied</p>
        </article>

        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-500">Active Contracts</p>
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-sky-600"><i class="fa-solid fa-file-contract"></i></span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $activeContracts }}</p>
            <p class="mt-1 text-xs text-gray-500">កំពុងជួល</p>
        </article>

        @if ($isAdmin)
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">Monthly Paid Revenue</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600"><i class="fa-solid fa-sack-dollar"></i></span>
                </div>
                <p class="mt-3 text-3xl font-bold text-gray-900">${{ number_format($monthlyPaidRevenue, 2) }}</p>
                <p class="mt-1 text-xs text-gray-500">Unpaid invoices: <span class="font-semibold text-rose-700">{{ $unpaidInvoiceCount }}</span></p>
            </article>
        @endif
    </section>

    <div class="mt-7 grid gap-6 {{ auth()->user()->role === 'admin' ? 'xl:grid-cols-2' : 'xl:grid-cols-1' }}">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-start justify-between">
                <div>
                    <h2 class="font-bold text-gray-900">Room Status Distribution</h2>
                    <p class="text-xs text-gray-500">ទំនេរ · មានអ្នកជួល · កំពុងជួសជុល</p>
                </div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
            <div class="relative mx-auto h-64 max-w-md">
                <canvas id="roomStatusChart" aria-label="Room status distribution chart"></canvas>
            </div>
        </section>

        @if (auth()->user()->role === 'admin')
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <h2 class="font-bold text-gray-900">Monthly Income</h2>
                        <p class="text-xs text-gray-500">Paid vs Unpaid invoices · Last 6 months</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"><i class="fa-solid fa-chart-column"></i></span>
                </div>
                <div class="relative h-64">
                    <canvas id="monthlyIncomeChart" aria-label="Monthly paid and unpaid invoice totals"></canvas>
                </div>
            </section>
        @endif
    </div>

    <div class="mt-7 grid gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-gray-900">វិក្កយបត្រមិនទាន់បង់</h2>
                    <p class="text-xs text-gray-500">Unpaid Invoices Alert</p>
                </div>
                <a href="{{ route('invoices.index', ['status' => 'unpaid']) }}" class="text-xs font-semibold text-indigo-700 hover:text-indigo-900">View all <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3">Invoice</th>
                            <th class="px-5 py-3">Room &amp; Tenant</th>
                            @if ($isAdmin)<th class="px-5 py-3 text-right">Amount</th>@endif
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($unpaidInvoices as $invoice)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 font-semibold text-gray-800">#{{ $invoice->id }}<span class="block text-xs font-normal text-gray-500">{{ $invoice->invoice_date->format('d/m/Y') }}</span></td>
                                <td class="px-5 py-3"><span class="font-semibold text-gray-800">{{ $invoice->contract->room->room_number }}</span><span class="block text-xs text-gray-500">{{ $invoice->contract->tenant->full_name }}</span></td>
                                @if ($isAdmin)<td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-gray-800">${{ number_format($invoice->total_amount, 2) }}</td>@endif
                                <td class="px-5 py-3 text-right"><a href="{{ route('invoices.show', $invoice) }}#payment" class="inline-flex items-center rounded-md bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">View / Pay</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isAdmin ? 4 : 3 }}" class="px-5 py-8 text-center text-sm text-gray-500">No unpaid invoices.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-gray-900">កិច្ចសន្យាជិតផុតកំណត់</h2>
                    <p class="text-xs text-gray-500">Contracts Expiring in 30 Days</p>
                </div>
                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">{{ $expiringContracts->count() }} upcoming</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr><th class="px-5 py-3">Room &amp; Tenant</th><th class="px-5 py-3">Expires</th><th class="px-5 py-3 text-right">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($expiringContracts as $contract)
                            <tr>
                                <td class="px-5 py-3"><span class="font-semibold text-gray-800">{{ $contract->room->room_number }}</span><span class="block text-xs text-gray-500">{{ $contract->tenant->full_name }}</span></td>
                                <td class="whitespace-nowrap px-5 py-3 text-gray-700">{{ $contract->end_date->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('contracts.show', $contract) }}" class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-gray-500">No contracts expiring within 30 days.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        new Chart(document.getElementById('roomStatusChart'), {
            type: 'doughnut',
            data: {
                labels: ['ទំនេរ / Available', 'មានអ្នកជួល / Occupied', 'កំពុងជួសជុល / Maintenance'],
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
                            label: 'Paid',
                            data: @json($monthlyPaidTotals),
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                            maxBarThickness: 36,
                        },
                        {
                            label: 'Unpaid',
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
