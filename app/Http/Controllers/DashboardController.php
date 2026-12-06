<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();

        $totalRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $monthRevenue = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $totalExpenses = (float) Expense::sum('amount');
        $monthExpenses = (float) Expense::where('expense_date', '>=', $monthStart)->sum('amount');
        $cashCollected = (float) Payment::where('status', 'completed')->sum('amount');
        $receivables = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_amount - paid_amount'));

        $customerCount = Customer::count();
        $vipCount = Customer::where('segment', 'vip')->count();
        $productCount = Product::where('status', 'active')->count();
        $lowStockProducts = Product::where('status', 'active')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(6)
            ->get();

        $overdueInvoices = Invoice::with('customer')
            ->where('status', 'overdue')
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $recentSales = Sale::with('customer')
            ->latest('sale_date')
            ->latest('id')
            ->limit(6)
            ->get();

        // 6-month revenue vs expenses chart series
        $months = [];
        $revenueSeries = [];
        $expenseSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();
            $months[] = $m->format('M Y');
            $revenueSeries[] = round((float) Sale::where('status', '!=', 'cancelled')
                ->whereBetween('sale_date', [$start, $end])
                ->sum('total_amount'), 2);
            $expenseSeries[] = round((float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount'), 2);
        }

        // Invoice status breakdown for donut chart
        $invoiceStatusCounts = Invoice::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $activeAutomations = AutomationRule::where('is_active', true)->count();

        return view('dashboard.index', compact(
            'totalRevenue',
            'monthRevenue',
            'totalExpenses',
            'monthExpenses',
            'cashCollected',
            'receivables',
            'customerCount',
            'vipCount',
            'productCount',
            'lowStockProducts',
            'overdueInvoices',
            'recentSales',
            'months',
            'revenueSeries',
            'expenseSeries',
            'invoiceStatusCounts',
            'activeAutomations'
        ));
    }

    public function businessProfile(): View
    {
        $profile = BusinessProfile::current();

        return view('business.profile', compact('profile'));
    }

    public function updateBusinessProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'industry' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'invoice_prefix' => ['required', 'string', 'max:15'],
            'fiscal_year_start' => ['required', 'string', 'max:20'],
            'invoice_footer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile = BusinessProfile::first();
        if ($profile) {
            $profile->update($data);
        } else {
            $data['user_id'] = auth()->id();
            BusinessProfile::create($data);
        }

        ActivityLog::record('business', 'profile_updated', 'Updated business profile settings.');

        return redirect()->route('business.profile')->with('success', 'Business profile updated successfully.');
    }
}
