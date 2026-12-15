<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\MeterReading;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');
        $status = in_array($status, ['all', 'unpaid', 'paid'], true) ? $status : 'all';
        $sort = $request->query('sort', 'newest');
        $sort = in_array($sort, ['newest', 'oldest', 'highest_amount', 'lowest_amount'], true)
            ? $sort
            : 'newest';

        $invoicesQuery = Invoice::query()
            ->with(['contract.tenant', 'contract.room', 'meterReading', 'payments'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('id', 'like', '%'.$search.'%')
                        ->orWhereHas('contract.tenant', fn (Builder $tenantQuery) => $tenantQuery
                            ->where('full_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('contract.room', fn (Builder $roomQuery) => $roomQuery
                            ->where('room_number', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== 'all', fn (Builder $query) => $query->where('payment_status', $status));

        match ($sort) {
            'oldest' => $invoicesQuery->orderBy('invoice_date')->orderBy('id'),
            'highest_amount' => $invoicesQuery->orderByDesc('total_amount')->orderByDesc('id'),
            'lowest_amount' => $invoicesQuery->orderBy('total_amount')->orderBy('id'),
            default => $invoicesQuery->latest('invoice_date')->latest('id'),
        };

        $invoices = $invoicesQuery
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('invoices._table', compact('invoices'));
        }

        return view('invoices.index', compact('invoices', 'search', 'status', 'sort'));
    }

    public function create(): View
    {
        $contracts = Contract::with([
            'room.roomType',
            'tenant',
            'meterReadings' => fn ($query) => $query
                ->orderByDesc('reading_date')
                ->orderByDesc('id'),
            'invoices:id,contract_id,invoice_date',
        ])
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        return view('invoices.create', compact('contracts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contract_id' => [
                'required',
                'integer',
                Rule::exists('contracts', 'id')->where('status', 'active'),
            ],
            'reading_date' => ['required', 'date'],
            'new_electric' => ['required', 'numeric', 'min:0'],
            'new_water' => ['required', 'numeric', 'min:0'],
            'electric_rate' => ['nullable', 'numeric', 'min:0'],
            'water_rate' => ['nullable', 'numeric', 'min:0'],
            'extra_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($validated): Invoice {
            $contract = Contract::query()
                ->whereKey($validated['contract_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($contract->status !== 'active') {
                throw ValidationException::withMessages([
                    'contract_id' => 'កិច្ចសន្យានេះមិនសកម្មទេ (This contract is not active).',
                ]);
            }

            $billingMonth = Carbon::parse($validated['reading_date'])->startOfMonth();
            $alreadyBilled = $contract->invoices()
                ->whereBetween('invoice_date', [
                    $billingMonth->toDateString(),
                    $billingMonth->copy()->endOfMonth()->toDateString(),
                ])
                ->exists();

            if ($alreadyBilled) {
                throw ValidationException::withMessages([
                    'contract_id' => 'កិច្ចសន្យានេះមានវិក្កយបត្ររួចហើយសម្រាប់ខែនេះ (This contract already has an invoice for the selected month).',
                ]);
            }

            $latestReading = MeterReading::query()
                ->where('contract_id', $contract->id)
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $oldElectric = (float) ($latestReading?->new_electric ?? 0);
            $oldWater = (float) ($latestReading?->new_water ?? 0);
            $newElectric = (float) $validated['new_electric'];
            $newWater = (float) $validated['new_water'];

            if ($newElectric < $oldElectric || $newWater < $oldWater) {
                throw ValidationException::withMessages([
                    'new_electric' => 'លេខកុងទ័រថ្មីមិនអាចតូចជាងលេខកុងទ័រចាស់បានទេ (The new meter reading cannot be less than the previous reading).',
                    'new_water' => 'លេខកុងទ័រថ្មីមិនអាចតូចជាងលេខកុងទ័រចាស់បានទេ (The new meter reading cannot be less than the previous reading).',
                ]);
            }

            $electricRate = (float) ($validated['electric_rate'] ?? 0.25);
            $waterRate = (float) ($validated['water_rate'] ?? 0.50);
            $extraFee = (float) ($validated['extra_fee'] ?? 0);
            $roomRent = (float) ($contract->agreed_rent ?? $contract->room()->with('roomType')->firstOrFail()->roomType->base_price);
            $electricCost = round(($newElectric - $oldElectric) * $electricRate, 2);
            $waterCost = round(($newWater - $oldWater) * $waterRate, 2);
            $totalAmount = round($roomRent + $electricCost + $waterCost + $extraFee, 2);

            $reading = MeterReading::create([
                'contract_id' => $contract->id,
                'reading_date' => $validated['reading_date'],
                'old_electric' => $oldElectric,
                'new_electric' => $newElectric,
                'old_water' => $oldWater,
                'new_water' => $newWater,
            ]);

            return Invoice::create([
                'contract_id' => $contract->id,
                'meter_reading_id' => $reading->id,
                'invoice_date' => $validated['reading_date'],
                'total_amount' => $totalAmount,
                'payment_status' => 'unpaid',
                'room_rent' => $roomRent,
                'electric_rate' => $electricRate,
                'electric_cost' => $electricCost,
                'water_rate' => $waterRate,
                'water_cost' => $waterCost,
                'extra_fee' => $extraFee,
            ]);
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'បានបង្កើតវិក្កយបត្រដោយជោគជ័យ (Invoice created successfully).');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'contract.tenant',
            'contract.room.roomType',
            'meterReading',
            'payments' => fn ($query) => $query->latest('payment_date')->latest('id'),
        ]);

        $reading = $invoice->meterReading;
        $roomRent = (float) ($invoice->room_rent ?? $invoice->contract->agreed_rent ?? $invoice->contract->room->roomType->base_price);
        $electricRate = (float) ($invoice->electric_rate ?? 0.25);
        $waterRate = (float) ($invoice->water_rate ?? 0.50);
        $electricCost = (float) ($invoice->electric_cost ?? (($reading->new_electric - $reading->old_electric) * $electricRate));
        $waterCost = (float) ($invoice->water_cost ?? (($reading->new_water - $reading->old_water) * $waterRate));
        $extraFee = (float) ($invoice->extra_fee ?? 0);

        return view('invoices.show', compact(
            'invoice',
            'reading',
            'roomRent',
            'electricRate',
            'waterRate',
            'electricCost',
            'waterCost',
            'extraFee',
        ));
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if ($invoice->payment_status !== 'unpaid') {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', 'មិនអាចកែប្រែវិក្កយបត្រដែលបានបង់រួចទេ (Paid invoices cannot be edited).');
        }

        $invoice->load(['contract.room.roomType', 'meterReading']);
        $roomRent = (float) ($invoice->room_rent ?? $invoice->contract->agreed_rent ?? $invoice->contract->room->roomType->base_price);
        $electricRate = (float) ($invoice->electric_rate ?? 0.25);
        $waterRate = (float) ($invoice->water_rate ?? 0.50);
        $extraFee = (float) ($invoice->extra_fee ?? 0);

        return view('invoices.edit', compact('invoice', 'roomRent', 'electricRate', 'waterRate', 'extraFee'));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'room_rent' => ['required', 'numeric', 'min:0'],
            'electric_rate' => ['required', 'numeric', 'min:0'],
            'water_rate' => ['required', 'numeric', 'min:0'],
            'extra_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $wasAlreadyPaid = DB::transaction(function () use ($invoice, $validated): bool {
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->payment_status !== 'unpaid') {
                return true;
            }

            $reading = MeterReading::query()
                ->whereKey($lockedInvoice->meter_reading_id)
                ->lockForUpdate()
                ->firstOrFail();

            $electricCost = round(
                ((float) $reading->new_electric - (float) $reading->old_electric) * (float) $validated['electric_rate'],
                2,
            );
            $waterCost = round(
                ((float) $reading->new_water - (float) $reading->old_water) * (float) $validated['water_rate'],
                2,
            );

            $lockedInvoice->update([
                'room_rent' => $validated['room_rent'],
                'electric_rate' => $validated['electric_rate'],
                'electric_cost' => $electricCost,
                'water_rate' => $validated['water_rate'],
                'water_cost' => $waterCost,
                'extra_fee' => $validated['extra_fee'],
                'total_amount' => round(
                    (float) $validated['room_rent'] + $electricCost + $waterCost + (float) $validated['extra_fee'],
                    2,
                ),
            ]);

            return false;
        });

        if ($wasAlreadyPaid) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('error', 'មិនអាចកែប្រែវិក្កយបត្រដែលបានបង់រួចទេ (Paid invoices cannot be edited).');
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'បានកែប្រែវិក្កយបត្រដោយជោគជ័យ (Invoice updated successfully).');
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'khqr'])],
            'reference_note' => ['nullable', 'string', 'max:255'],
        ]);

        $wasAlreadyPaid = DB::transaction(function () use ($invoice, $validated): bool {
            $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->payment_status === 'paid') {
                return true;
            }

            Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'payment_date' => now()->toDateString(),
                'amount_paid' => $lockedInvoice->total_amount,
                'payment_method' => $validated['payment_method'],
                'reference_note' => $validated['reference_note'] ?? null,
            ]);

            $lockedInvoice->update(['payment_status' => 'paid']);

            return false;
        });

        if ($wasAlreadyPaid) {
            return back()->with('error', 'វិក្កយបត្រនេះបានបង់រួចហើយ (This invoice has already been paid).');
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'បានកត់ត្រាការបង់ប្រាក់ដោយជោគជ័យ (Payment recorded successfully).');
    }

    public function khqrImage(): StreamedResponse
    {
        $path = config('services.aba.khqr_image');

        abort_unless(is_string($path) && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public function export(): StreamedResponse
    {
        $invoices = Invoice::with([
            'contract.tenant',
            'contract.room',
            'meterReading',
            'payments' => fn ($query) => $query->orderBy('id'),
        ])
            ->orderBy('id');

        return response()->streamDownload(function () use ($invoices): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Invoice #',
                'Room',
                'Tenant',
                'Billing Date',
                'Electric Old',
                'Electric New',
                'Electric Usage',
                'Electric Rate',
                'Electric Cost',
                'Water Old',
                'Water New',
                'Water Usage',
                'Water Rate',
                'Water Cost',
                'Room Rent',
                'Extra Fee',
                'Total USD',
                'Status',
                'Payment Method',
                'Payment Date',
                'Payment Reference',
            ]);

            $csvSafe = static function (string $value): string {
                return preg_match('/^[\t\r\n ]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
            };

            $invoices->chunkById(500, function ($batch) use ($output, $csvSafe): void {
                foreach ($batch as $invoice) {
                    $payment = $invoice->payments->last();
                    $reading = $invoice->meterReading;
                    fputcsv($output, [
                        $invoice->id,
                        $csvSafe($invoice->contract->room->room_number),
                        $csvSafe($invoice->contract->tenant->full_name),
                        $invoice->invoice_date->toDateString(),
                        $reading?->old_electric ?? '',
                        $reading?->new_electric ?? '',
                        $reading ? $reading->new_electric - $reading->old_electric : '',
                        $invoice->electric_rate ?? '',
                        $invoice->electric_cost ?? '',
                        $reading?->old_water ?? '',
                        $reading?->new_water ?? '',
                        $reading ? $reading->new_water - $reading->old_water : '',
                        $invoice->water_rate ?? '',
                        $invoice->water_cost ?? '',
                        $invoice->room_rent ?? '',
                        $invoice->extra_fee ?? '',
                        $invoice->total_amount,
                        $invoice->payment_status,
                        $payment?->payment_method ?? '',
                        $payment?->payment_date?->toDateString() ?? '',
                        $payment?->reference_note ? $csvSafe($payment->reference_note) : '',
                    ]);
                }
            });

            fclose($output);
        }, 'invoices-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
