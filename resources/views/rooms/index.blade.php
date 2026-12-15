@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto">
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

    <div class="flex flex-col md:flex-row md:items-center justify-between pb-6 border-b border-gray-200 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ការគ្រប់គ្រងបន្ទប់​ /​ Room Management</h1>
            <p class="text-sm text-gray-500 mt-1">ស្វែងរក និងតម្រៀបបន្ទប់តាមឈ្មោះ ស្ថានភាព និងតម្លៃជួល។</p>
        </div>
        <div class="mt-4 md:mt-0 flex items-center space-x-3">
            <span class="bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                Total Rooms: {{ $rooms->total() }}
            </span>
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('rooms.trash') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <i class="fa-solid fa-trash-can mr-2 text-gray-500"></i>
                    Trash / ទិន្នន័យបានលុប
                </a>
                <a href="{{ route('rooms.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fa-solid fa-plus mr-2"></i>
                    បន្ថែមបន្ទប់ថ្មី (Add Room)
                </a>
            @endif
        </div>
    </div>

    <form data-live-table-toolbar class="mb-5 grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_220px_220px]">
        <label class="sr-only" for="room-search">ស្វែងរកបន្ទប់</label>
        <input id="room-search" name="search" type="search" value="{{ $search }}" placeholder="ស្វែងរក..." class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        <label class="sr-only" for="room-status">ស្ថានភាពទាំងអស់...</label>
        <select id="room-status" name="status" data-default="all" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="all" @selected($status === 'all')>ស្ថានភាពទាំងអស់...</option>
            <option value="available" @selected($status === 'available')>បន្ទប់ទំនេរ</option>
            <option value="occupied" @selected($status === 'occupied')>មានអ្នកជួល</option>
            <option value="maintenance" @selected($status === 'maintenance')>កំពុងជួសជុល</option>
        </select>
        <label class="sr-only" for="room-sort">តម្រៀបតាម...</label>
        <select id="room-sort" name="sort" data-default="room_number_asc" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <option value="room_number_asc" @selected($sort === 'room_number_asc')>តម្រៀបតាម... លេខបន្ទប់ (កើន)</option>
            <option value="room_number_desc" @selected($sort === 'room_number_desc')>លេខបន្ទប់ (ចុះ)</option>
            <option value="base_price_asc" @selected($sort === 'base_price_asc')>តម្លៃជួល (ទាបទៅខ្ពស់)</option>
            <option value="base_price_desc" @selected($sort === 'base_price_desc')>តម្លៃជួល (ខ្ពស់ទៅទាប)</option>
        </select>
    </form>
    <p id="live-table-error" class="mb-3 text-sm text-red-700" role="alert" aria-live="polite"></p>
    <div id="table-container">
        @include('rooms._table')
    </div>
</div>
@include('shared.live-table-script')
@endsection