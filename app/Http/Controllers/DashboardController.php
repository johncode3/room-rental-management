<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $isAdmin = auth()->user()->role === 'admin';
        $totalRooms = Room::count();
        $availableRooms = Room::where('status', 'available')->count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $maintenanceRooms = Room::where('status', 'maintenance')->count();
        $activeContracts = Contract::where('status', 'active')->count();

        $monthlyPaidRevenue = null;
        $unpaidInvoiceCount = null;
        $monthlyIncomeLabels = [];
        $monthlyPaidTotals = [];
        $monthlyUnpaidTotals = [];
        if ($isAdmin) {
            $monthlyPaidRevenue = Payment::whereBetween('payment_date', [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ])->sum('amount_paid');
            $unpaidInvoiceCount = Invoice::where('payment_status', 'unpaid')->count();

            $chartStart = $today->copy()->startOfMonth()->subMonths(5);
            $invoicesByMonth = Invoice::whereBetween('invoice_date', [
                $chartStart->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ])->get(['invoice_date', 'total_amount', 'payment_status'])
                ->groupBy(fn (Invoice $invoice): string => $invoice->invoice_date->format('Y-m'));

            for ($offset = 0; $offset < 6; $offset++) {
                $month = $chartStart->copy()->addMonths($offset);
                $monthlyIncomeLabels[] = $month->format('M Y');
                $monthInvoices = $invoicesByMonth->get($month->format('Y-m'), collect());
                $monthlyPaidTotals[] = round($monthInvoices
                    ->where('payment_status', 'paid')
                    ->sum(fn (Invoice $invoice): float => (float) $invoice->total_amount), 2);
                $monthlyUnpaidTotals[] = round($monthInvoices
                    ->where('payment_status', 'unpaid')
                    ->sum(fn (Invoice $invoice): float => (float) $invoice->total_amount), 2);
            }
        }

        $unpaidInvoices = Invoice::with(['contract.tenant', 'contract.room'])
            ->where('payment_status', 'unpaid')
            ->latest('invoice_date')
            ->limit(10)
            ->get();

        $expiringContracts = Contract::with(['tenant', 'room'])
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [
                $today->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
            ])
            ->orderBy('end_date')
            ->get();

        return view('dashboard', compact(
            'isAdmin',
            'totalRooms',
            'availableRooms',
            'occupiedRooms',
            'maintenanceRooms',
            'activeContracts',
            'monthlyPaidRevenue',
            'unpaidInvoiceCount',
            'monthlyIncomeLabels',
            'monthlyPaidTotals',
            'monthlyUnpaidTotals',
            'unpaidInvoices',
            'expiringContracts',
        ));
    }
}
