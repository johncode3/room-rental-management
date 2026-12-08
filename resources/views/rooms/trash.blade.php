@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl">
    @if (session('success'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col justify-between gap-4 border-b border-gray-200 pb-6 sm:flex-row sm:items-center">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-rose-600">Room archive</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Trash / ទិន្នន័យបានលុប</h1>
            <p class="mt-1 text-sm text-gray-500">Restore a room to return it to the active room list.</p>
        </div>
        <a href="{{ route('rooms.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Rooms
        </a>
    </div>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-gray-900">Deleted Rooms</h2>
                <p class="text-xs text-gray-500">{{ $rooms->count() }} rooms in trash</p>
            </div>
            <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700"><i class="fa-solid fa-trash-can mr-1"></i> Soft deleted</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Room</th>
                        <th class="px-5 py-3">Room Type</th>
                        <th class="px-5 py-3">Deleted</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rooms as $room)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4 font-bold text-gray-900">Room {{ $room->room_number }}</td>
                            <td class="px-5 py-4 text-gray-600">{{ $room->roomType->type_name }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-gray-500">{{ $room->deleted_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4">
                                <form action="{{ route('rooms.restore', $room->id) }}" method="POST" class="flex justify-end">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                        <i class="fa-solid fa-rotate-left mr-2"></i> Restore / ទាញមកវិញ
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400"><i class="fa-solid fa-trash-can"></i></span>
                                <p class="mt-3 font-semibold text-gray-700">Trash is empty</p>
                                <p class="mt-1 text-sm text-gray-500">Deleted rooms will appear here for restoration.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
