<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50/80 text-xs font-semibold uppercase tracking-wider text-gray-600">
                    <th class="px-6 py-3.5">លេខបន្ទប់ / Room</th>
                    <th class="px-6 py-3.5">ប្រភេទបន្ទប់ / Type</th>
                    <th class="px-6 py-3.5">តម្លៃជួល / Price</th>
                    <th class="px-6 py-3.5">ស្ថានភាព / Status</th>
                    <th class="px-6 py-3.5 text-right">សកម្មភាព / Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse ($rooms as $room)
                    <tr class="transition-colors hover:bg-gray-50/80">
                        <td class="flex items-center space-x-2 px-6 py-4 font-bold text-gray-900">
                            <i class="fa-solid fa-door-closed text-xs text-gray-400"></i>
                            <span>Room {{ $room->room_number }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">{{ $room->roomType->type_name ?? 'N/A' }}</td>
                        <td class="px-6 py-4 font-semibold text-gray-900">
                            ${{ number_format($room->roomType->base_price ?? 0, 2) }}
                            <span class="text-xs font-normal text-gray-400">/mo</span>
                        </td>
                        <td class="px-6 py-4">
                            @if ($room->status === 'available')
                                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-green-500"></span><span class="font-khmer">ទំនេរ (Available)</span>
                                </span>
                            @elseif ($room->status === 'occupied')
                                <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                                    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-blue-500"></span><span class="font-khmer">មានអ្នកជួល (Occupied)</span>
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-amber-500"></span><span class="font-khmer">កំពុងជួសជុល (Maintenance)</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="{{ route('rooms.show', $room) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50" title="មើលបន្ទប់" aria-label="មើលបន្ទប់">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @if (auth()->user()->role === 'admin')
                                    <a href="{{ route('rooms.edit', $room) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100" title="កែប្រែបន្ទប់" aria-label="កែប្រែបន្ទប់">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form action="{{ route('rooms.destroy', $room) }}" method="POST" onsubmit="return confirm('តើអ្នកប្រាកដថាចង់លុបបន្ទប់នេះឬ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-700 hover:bg-red-100" title="លុបបន្ទប់" aria-label="លុបបន្ទប់">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-gray-400">មិនមានបន្ទប់ដែលត្រូវនឹងការស្វែងរកទេ។</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rooms->hasPages())
        <div class="border-t border-gray-100 px-4 py-3">{{ $rooms->links() }}</div>
    @endif
</div>
