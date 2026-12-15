<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-600">
                    <th class="px-4 py-3">Invoice #</th>
                    <th class="px-4 py-3">Room &amp; Tenant</th>
                    <th class="px-4 py-3">Billing Date</th>
                    <th class="px-4 py-3 text-right">Total USD</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse ($invoices as $invoice)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-4 py-4 font-semibold text-gray-900">#{{ $invoice->id }}</td>
                        <td class="px-4 py-4">
                            <p class="font-bold text-gray-900">Room {{ $invoice->contract->room->room_number }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $invoice->contract->tenant->full_name }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-gray-600">{{ $invoice->invoice_date->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-gray-900">${{ number_format($invoice->total_amount, 2) }}</td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @if ($invoice->payment_status === 'paid')
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">បង់រួច</span>
                            @else
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">មិនទាន់បង់</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('invoices.show', $invoice) }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50" aria-label="មើលវិក្កយបត្រ">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                                @if ($invoice->payment_status === 'unpaid' && auth()->user()->role === 'admin')
                                    <a href="{{ route('invoices.edit', $invoice) }}" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Edit</a>
                                    <a href="{{ route('invoices.show', $invoice) }}#payment" class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Pay</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">មិនទាន់មានវិក្កយបត្រទេ / No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($invoices->hasPages())
        <div class="border-t border-gray-100 px-4 py-3">{{ $invoices->links() }}</div>
    @endif
</div>
