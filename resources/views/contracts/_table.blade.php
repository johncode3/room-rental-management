<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full table-fixed border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <th class="w-[15%] px-4 py-3">បន្ទប់ / Room</th>
                    <th class="w-[20%] px-4 py-3">អ្នកជួល / Tenant</th>
                    <th class="w-[17%] px-4 py-3">ថ្លៃជួល / Rent</th>
                    <th class="w-[25%] px-4 py-3">ស្ថានភាព / Status</th>
                    <th class="w-[24%] px-4 py-3 text-right">សកម្មភាព / Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse ($contracts as $contract)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-4">
                            <p class="truncate font-bold text-gray-900">Room {{ $contract->room->room_number }}</p>
                            <p class="mt-1 truncate text-xs text-gray-500">{{ $contract->room->roomType->type_name }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex min-w-0 items-center gap-2.5">
                                @if ($contract->tenant->profile_photo)
                                    <img src="{{ asset('storage/'.$contract->tenant->profile_photo) }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">
                                        {{ collect(explode(' ', trim($contract->tenant->full_name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-900">{{ $contract->tenant->full_name }}</p>
                                    <p class="mt-1 truncate text-xs text-gray-500">{{ $contract->tenant->phone }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <p class="font-bold text-gray-900">${{ number_format($contract->agreed_rent ?? $contract->room->roomType->base_price, 2) }}<span class="ml-1 text-xs font-normal text-gray-500">/mo</span></p>
                            <p class="mt-1 text-xs text-gray-500">{{ $contract->occupants_count }} នាក់</p>
                        </td>
                        <td class="px-4 py-4">
                            @if ($contract->status === 'active')
                                <span class="inline-flex whitespace-nowrap rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">កំពុងជួល</span>
                            @else
                                <span class="inline-flex whitespace-nowrap rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-600">ឈប់ជួល</span>
                            @endif
                            <p class="mt-1 text-xs text-gray-500">{{ $contract->start_date->format('d-m-Y') }} ដល់ {{ $contract->end_date?->format('d-m-Y') ?? 'Ongoing' }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex flex-nowrap items-center justify-end gap-1.5">
                                <a href="{{ route('contracts.show', $contract) }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50" title="មើលកិច្ចសន្យា">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                                @if ($contract->status === 'active' && auth()->user()->role === 'admin')
                                    <a href="{{ route('contracts.edit', $contract) }}" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" title="កែប្រែកិច្ចសន្យា">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                    <form action="{{ route('contracts.checkout', $contract) }}" method="POST" onsubmit="return confirm('តើបញ្ចប់ការជួលនេះឬ?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100" title="បញ្ចប់ការជួល">
                                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>ចាកចេញ</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">មិនមានកិច្ចសន្យាដែលត្រូវនឹងការស្វែងរកទេ។</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($contracts->hasPages())
        <div class="border-t border-gray-100 px-4 py-3">{{ $contracts->links() }}</div>
    @endif
</div>
