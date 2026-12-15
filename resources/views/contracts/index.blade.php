@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl">
    @if (session('success'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col justify-between border-b border-gray-200 pb-6 md:flex-row md:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">អ្នកជួល និងកិច្ចសន្យា / Tenants &amp; Contracts</h1>
            <p class="mt-1 text-sm text-gray-500">ស្វែងរក និងតម្រៀបកិច្ចសន្យាតាមអ្នកជួល ស្ថានភាព និងកាលបរិច្ឆេទ។</p>
        </div>
        @if (auth()->user()->role === 'admin')
            <a href="{{ route('contracts.create') }}" class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 md:mt-0">
                <i class="fa-solid fa-plus mr-2"></i>
                ចុះកិច្ចសន្យាជួលថ្មី (New Check-In)
            </a>
        @endif
    </div>

    <form data-live-table-toolbar class="mb-5 grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_220px_220px]">
        <label class="sr-only" for="contract-search">ស្វែងរកកិច្ចសន្យា</label>
        <input id="contract-search" name="search" type="search" value="{{ $search }}" placeholder="ស្វែងរក..." class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        <label class="sr-only" for="contract-status">ស្ថានភាពទាំងអស់...</label>
        <select id="contract-status" name="status" data-default="all" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="all" @selected($status === 'all')>ស្ថានភាពទាំងអស់...</option>
            <option value="active" @selected($status === 'active')>កំពុងជួល</option>
            <option value="ended" @selected($status === 'ended')>បានបញ្ចប់</option>
        </select>
        <label class="sr-only" for="contract-sort">តម្រៀបតាម...</label>
        <select id="contract-sort" name="sort" data-default="newest" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="newest" @selected($sort === 'newest')>តម្រៀបតាម... ថ្មីបំផុត</option>
            <option value="start_date" @selected($sort === 'start_date')>ថ្ងៃចាប់ផ្តើមថ្មីបំផុត</option>
            <option value="end_date_soon" @selected($sort === 'end_date_soon')>ថ្ងៃផុតកំណត់ឆាប់បំផុត</option>
            <option value="agreed_rent" @selected($sort === 'agreed_rent')>ថ្លៃជួលខ្ពស់បំផុត</option>
        </select>
    </form>
    <p id="live-table-error" class="mb-3 text-sm text-red-700" role="alert" aria-live="polite"></p>
    <div id="table-container">
        @include('contracts._table')
    </div>
</div>
@include('shared.live-table-script')
@endsection
