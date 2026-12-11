<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Services\BusinessContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();

        $salesRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $otherIncome = (float) Income::where('status', 'received')->sum('amount');
        $totalRevenue = $salesRevenue + $otherIncome;
        $monthRevenue = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount')
            + (float) Income::where('status', 'received')->where('income_date', '>=', $monthStart)->sum('amount');
        $totalExpenses = (float) Expense::sum('amount');
        $monthExpenses = (float) Expense::where('expense_date', '>=', $monthStart)->sum('amount');
        $purchaseTotal = (float) Purchase::where('status', '!=', 'cancelled')->sum('total_amount');
        $cashCollected = (float) Payment::where('status', 'completed')->sum('amount') + $otherIncome;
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

        $myTasks = Schema::hasTable('tasks')
            ? Task::with('customer')->where('assigned_to', $user->id)->where('status', '!=', 'completed')->orderBy('due_date')->limit(6)->get()
            : collect();
        $assignedTickets = Schema::hasTable('support_tickets')
            ? SupportTicket::where('assigned_to', $user->id)->whereIn('status', ['open', 'in_progress', 'waiting_for_user'])->latest()->limit(5)->get()
            : collect();
        $assignedInquiries = Schema::hasTable('inquiries')
            ? Inquiry::where('assigned_to', $user->id)->whereIn('status', ['new', 'in_review', 'follow_up'])->latest()->limit(5)->get()
            : collect();
        $teamOpenTicketsCount = Schema::hasTable('support_tickets') ? SupportTicket::whereIn('status', ['open', 'in_progress'])->count() : 0;
        $teamPendingInquiriesCount = Schema::hasTable('inquiries') ? Inquiry::whereIn('status', ['new', 'in_review', 'follow_up'])->count() : 0;
        $teamPendingTasksCount = Schema::hasTable('tasks') ? Task::where('status', '!=', 'completed')->count() : 0;

        $fulfillmentCounts = [
            'placed' => Schema::hasColumn('sales', 'fulfillment_status')
                ? Sale::where('status', '!=', 'cancelled')->whereIn('fulfillment_status', ['placed', 'packed'])->count()
                : Sale::whereIn('status', ['pending', 'confirmed'])->count(),
            'shipped' => Schema::hasColumn('sales', 'fulfillment_status')
                ? Sale::where('status', '!=', 'cancelled')->where('fulfillment_status', 'shipped')->count()
                : 0,
            'delivered' => Schema::hasColumn('sales', 'fulfillment_status')
                ? Sale::where('status', '!=', 'cancelled')->where('fulfillment_status', 'delivered')->count()
                : Sale::where('status', 'completed')->count(),
            'today_orders' => Sale::where('status', '!=', 'cancelled')->whereDate('sale_date', $now->toDateString())->count(),
        ];

        return view('dashboard.index', compact(
            'user',
            'totalRevenue',
            'otherIncome',
            'purchaseTotal',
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
            'activeAutomations',
            'myTasks',
            'assignedTickets',
            'assignedInquiries',
            'teamOpenTicketsCount',
            'teamPendingInquiriesCount',
            'teamPendingTasksCount',
            'fulfillmentCounts'
        ));
    }

    public function staffDashboard(): View
    {
        return $this->index();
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
            'state' => ['nullable', 'string', 'max:80'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:80'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'upi_id' => ['nullable', 'string', 'max:120'],
            'upi_name' => ['nullable', 'string', 'max:120'],
            'upi_qr_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_upi_qr_image' => ['nullable', 'boolean'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'invoice_prefix' => ['required', 'string', 'max:15'],
            'fiscal_year_start' => ['required', 'string', 'max:20'],
            'invoice_footer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        unset($data['upi_qr_image'], $data['remove_upi_qr_image']);

        $profile = BusinessContext::activeBusiness() ?? BusinessProfile::first();
        $existingQr = $profile?->upi_qr_image;

        if ($request->hasFile('upi_qr_image')) {
            $dir = public_path('uploads/qr');
            File::ensureDirectoryExists($dir);
            if ($existingQr && File::exists(public_path($existingQr))) {
                File::delete(public_path($existingQr));
            }
            $file = $request->file('upi_qr_image');
            $filename = 'upi_qr_'.($profile?->id ?? 'biz').'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['upi_qr_image'] = 'uploads/qr/'.$filename;
        } elseif ($request->boolean('remove_upi_qr_image')) {
            if ($existingQr && File::exists(public_path($existingQr))) {
                File::delete(public_path($existingQr));
            }
            $data['upi_qr_image'] = null;
        }

        if ($profile) {
            $profile->update($data);
        } else {
            $data['user_id'] = auth()->id();
            $data['status'] = 'active';
            $profile = BusinessProfile::create($data);
            BusinessContext::setActiveBusinessId($profile->id);
        }

        ActivityLog::record('business', 'profile_updated', 'Updated business profile settings.');

        return redirect()->route('business.profile')->with('success', 'Business profile updated successfully.');
    }
}
