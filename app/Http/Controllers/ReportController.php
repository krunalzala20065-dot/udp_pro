<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SpreadsheetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $start = $request->query('start_date', Carbon::now()->subMonths(5)->startOfMonth()->toDateString());
        $end = $request->query('end_date', Carbon::now()->toDateString());

        $salesRevenue = (float) Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $end])
            ->sum('total_amount');

        $ordersCount = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $end])
            ->count();

        $expensesTotal = (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount');
        $paymentsCollected = (float) Payment::where('status', 'completed')
            ->whereBetween('payment_date', [$start, $end])
            ->sum('amount');

        $netProfit = $salesRevenue - $expensesTotal;
        $profitMargin = $salesRevenue > 0 ? round(($netProfit / $salesRevenue) * 100, 1) : 0;

        // Top products in range
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'cancelled')
            ->whereBetween('sales.sale_date', [$start, $end])
            ->select(
                'sale_items.product_name',
                DB::raw('SUM(sale_items.quantity) as total_qty'),
                DB::raw('SUM(sale_items.total_price) as total_revenue')
            )
            ->groupBy('sale_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit(8)
            ->get();

        // Top customers in range
        $topCustomers = Customer::withSum([
            'sales as period_spend' => fn ($q) => $q->where('status', '!=', 'cancelled')->whereBetween('sale_date', [$start, $end]),
        ], 'total_amount')
            ->orderByDesc('period_spend')
            ->limit(8)
            ->get()
            ->filter(fn ($c) => (float) ($c->period_spend ?? 0) > 0);

        // Monthly chart points in range
        $monthlyLabels = [];
        $monthlyRevenue = [];
        $monthlyExpense = [];
        $cursor = Carbon::parse($start)->startOfMonth();
        $endMonth = Carbon::parse($end)->endOfMonth();

        while ($cursor <= $endMonth && count($monthlyLabels) < 12) {
            $mStart = $cursor->copy()->startOfMonth()->toDateString();
            $mEnd = $cursor->copy()->endOfMonth()->toDateString();
            $monthlyLabels[] = $cursor->format('M Y');
            $monthlyRevenue[] = round((float) Sale::where('status', '!=', 'cancelled')->whereBetween('sale_date', [$mStart, $mEnd])->sum('total_amount'), 2);
            $monthlyExpense[] = round((float) Expense::whereBetween('expense_date', [$mStart, $mEnd])->sum('amount'), 2);
            $cursor->addMonth();
        }

        // Expense by category
        $expenseByCategory = Expense::whereBetween('expense_date', [$start, $end])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        // Inventory valuation & AR summary
        $inventoryValuation = (float) Product::where('status', 'active')->sum(DB::raw('cost_price * stock_quantity'));
        $potentialRetail = (float) Product::where('status', 'active')->sum(DB::raw('selling_price * stock_quantity'));
        $overdueReceivables = (float) Invoice::where('status', 'overdue')->sum(DB::raw('total_amount - paid_amount'));

        return view('reports.index', compact(
            'start',
            'end',
            'salesRevenue',
            'ordersCount',
            'expensesTotal',
            'paymentsCollected',
            'netProfit',
            'profitMargin',
            'topProducts',
            'topCustomers',
            'monthlyLabels',
            'monthlyRevenue',
            'monthlyExpense',
            'expenseByCategory',
            'inventoryValuation',
            'potentialRetail',
            'overdueReceivables'
        ));
    }

    public function exportFinancialSummary(Request $request, SpreadsheetService $sheets): StreamedResponse
    {
        $start = $request->query('start_date', Carbon::now()->subMonths(5)->startOfMonth()->toDateString());
        $end = $request->query('end_date', Carbon::now()->toDateString());

        $sales = Sale::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $end])
            ->orderBy('sale_date')
            ->get();

        $headers = ['Sale Number', 'Date', 'Customer', 'Status', 'Subtotal', 'Tax', 'Discount', 'Total'];
        $rows = $sales->map(fn (Sale $s) => [
            $s->sale_number,
            $s->sale_date?->toDateString(),
            $s->customer?->name ?? 'Customer',
            ucfirst($s->status),
            (float) $s->subtotal,
            (float) $s->tax_amount,
            (float) $s->discount_amount,
            (float) $s->total_amount,
        ])->all();

        $format = $request->query('format', 'csv');
        if ($format === 'xlsx') {
            return $sheets->streamXlsx("bizpilot_report_{$start}_to_{$end}.xlsx", $headers, $rows, 'Sales Report');
        }

        return $sheets->streamCsv("bizpilot_report_{$start}_to_{$end}.csv", $headers, $rows);
    }
}
