<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['month', 'all'])],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
        ]);

        $period = $validated['period'] ?? 'month';
        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);
        $allTime = $period === 'all';

        $invoiceQuery = Invoice::query()->with([
            'contract.tenant',
            'contract.room.roomType',
            'meterReading',
            'payments',
        ]);

        if (! $allTime) {
            $invoiceQuery->whereMonth('invoice_date', $month)
                ->whereYear('invoice_date', $year);
        }

        $invoices = $invoiceQuery
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $invoices->getCollection()->each(function (Invoice $invoice): void {
            $reading = $invoice->meterReading;
            $electricRate = (float) ($invoice->electric_rate ?? 0.25);
            $waterRate = (float) ($invoice->water_rate ?? 0.50);

            $invoice->setAttribute(
                'report_room_rent',
                (float) ($invoice->room_rent
                    ?? $invoice->contract->agreed_rent
                    ?? $invoice->contract->room->roomType->base_price),
            );
            $invoice->setAttribute(
                'report_electric_cost',
                (float) ($invoice->electric_cost
                    ?? ((float) ($reading?->new_electric ?? 0) - (float) ($reading?->old_electric ?? 0)) * $electricRate),
            );
            $invoice->setAttribute(
                'report_water_cost',
                (float) ($invoice->water_cost
                    ?? ((float) ($reading?->new_water ?? 0) - (float) ($reading?->old_water ?? 0)) * $waterRate),
            );
            $invoice->setAttribute('report_extra_fee', (float) ($invoice->extra_fee ?? 0));
        });

        $totalsQuery = DB::table('invoices')
            ->join('contracts', 'contracts.id', '=', 'invoices.contract_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'contracts.room_id')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->leftJoin('meter_readings', 'meter_readings.id', '=', 'invoices.meter_reading_id');

        if (! $allTime) {
            $totalsQuery->whereMonth('invoices.invoice_date', $month)
                ->whereYear('invoices.invoice_date', $year);
        }

        $totals = $totalsQuery
            ->selectRaw('COALESCE(SUM(COALESCE(invoices.room_rent, contracts.agreed_rent, room_types.base_price, 0)), 0) as room_rent_total')
            ->selectRaw('COALESCE(SUM(COALESCE(invoices.electric_cost, (COALESCE(meter_readings.new_electric, 0) - COALESCE(meter_readings.old_electric, 0)) * COALESCE(invoices.electric_rate, 0.25), 0)), 0) as electricity_total')
            ->selectRaw('COALESCE(SUM(COALESCE(invoices.water_cost, (COALESCE(meter_readings.new_water, 0) - COALESCE(meter_readings.old_water, 0)) * COALESCE(invoices.water_rate, 0.50), 0)), 0) as water_total')
            ->selectRaw('COALESCE(SUM(COALESCE(invoices.extra_fee, 0)), 0) as extra_fees_total')
            ->first();

        $paymentQuery = Payment::query()
            ->whereHas('invoice', function (Builder $query) use ($allTime, $month, $year): void {
                $query->where('payment_status', 'paid');

                if (! $allTime) {
                    $query->whereMonth('invoice_date', $month)
                        ->whereYear('invoice_date', $year);
                }
            });

        $totalCollected = (float) $paymentQuery->sum('amount_paid');
        $unpaidQuery = Invoice::query()->where('payment_status', 'unpaid');
        if (! $allTime) {
            $unpaidQuery->whereMonth('invoice_date', $month)
                ->whereYear('invoice_date', $year);
        }
        $totalUnpaid = (float) $unpaidQuery->sum('total_amount');

        $currentYear = now()->year;
        $earliestInvoiceDate = Invoice::min('invoice_date');
        $earliestYear = $earliestInvoiceDate
            ? min($currentYear, Carbon::parse($earliestInvoiceDate)->year)
            : $currentYear;
        $years = range($currentYear, $earliestYear);

        return view('reports.index', compact(
            'invoices',
            'period',
            'month',
            'year',
            'years',
            'totals',
            'totalCollected',
            'totalUnpaid',
        ));
    }
}
