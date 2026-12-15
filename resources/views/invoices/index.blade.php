@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl">
    @if (session('success'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">{{ session('error') }}</div>
    @endif

    <div class="mb-6 flex flex-col justify-between gap-4 border-b border-gray-200 pb-6 md:flex-row md:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">កុងទ័រ និងវិក្កយបត្រ / Utility &amp; Invoices</h1>
            <p class="mt-1 text-sm text-gray-500">ស្វែងរក និងតម្រៀបវិក្កយបត្រតាមបន្ទប់ អ្នកជួល និងស្ថានភាពបង់ប្រាក់។</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('invoices.export') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    <i class="fa-solid fa-file-csv mr-2"></i> Export Excel (.csv)
                </a>
            @endif
            <a href="{{ route('invoices.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i class="fa-solid fa-plus mr-2"></i>កត់កុងទ័រ និងចេញវិក្កយបត្រ (New Bill)
            </a>
        </div>
    </div>

    <form data-live-table-toolbar class="mb-5 grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_220px_220px]">
        <label class="sr-only" for="invoice-search">ស្វែងរកវិក្កយបត្រ</label>
        <input id="invoice-search" name="search" type="search" value="{{ $search }}" placeholder="ស្វែងរក..." class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        <label class="sr-only" for="invoice-status">ស្ថានភាពទាំងអស់...</label>
        <select id="invoice-status" name="status" data-default="all" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="all" @selected($status === 'all')>ស្ថានភាពទាំងអស់...</option>
            <option value="unpaid" @selected($status === 'unpaid')>មិនទាន់បង់</option>
            <option value="paid" @selected($status === 'paid')>បានបង់រួច</option>
        </select>
        <label class="sr-only" for="invoice-sort">តម្រៀបតាម...</label>
        <select id="invoice-sort" name="sort" data-default="newest" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="newest" @selected($sort === 'newest')>តម្រៀបតាម... ថ្មីបំផុត</option>
            <option value="oldest" @selected($sort === 'oldest')>ចាស់បំផុត</option>
            <option value="highest_amount" @selected($sort === 'highest_amount')>ទឹកប្រាក់ខ្ពស់បំផុត</option>
            <option value="lowest_amount" @selected($sort === 'lowest_amount')>ទឹកប្រាក់ទាបបំផុត</option>
        </select>
    </form>
    <p id="live-table-error" class="mb-3 text-sm text-red-700" role="alert" aria-live="polite"></p>
    <div id="table-container">
        @include('invoices._table')
    </div>
</div>
@include('shared.live-table-script')
@endsection
