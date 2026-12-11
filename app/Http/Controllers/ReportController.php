<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\MessagingService;
use App\Services\PdfInvoiceService;
use App\Services\SpreadsheetService;
use App\Services\UpiPaymentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

        $otherIncome = (float) Income::where('status', 'received')
            ->whereBetween('income_date', [$start, $end])
            ->sum('amount');

        $purchaseSpend = (float) Purchase::where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', [$start, $end])
            ->sum('total_amount');

        $ordersCount = Sale::where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $end])
            ->count();

        $expensesTotal = (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount');
        $paymentsCollected = (float) Payment::where('status', 'completed')
            ->whereBetween('payment_date', [$start, $end])
            ->sum('amount') + $otherIncome;

        $totalPeriodRevenue = $salesRevenue + $otherIncome;
        $netProfit = $totalPeriodRevenue - $expensesTotal;
        $profitMargin = $totalPeriodRevenue > 0 ? round(($netProfit / $totalPeriodRevenue) * 100, 1) : 0;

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

        // Indian GST (GSTR-1 Outward Supplies) Summary in period
        $gstInvoices = Invoice::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereDate('issue_date', '>=', $start)
            ->whereDate('issue_date', '<=', $end)
            ->orderBy('issue_date')
            ->get();

        $gstSummary = [
            'taxable_value' => (float) $gstInvoices->sum(fn ($i) => max(0, (float) $i->subtotal - (float) $i->discount_amount)),
            'cgst' => (float) $gstInvoices->sum('cgst_amount'),
            'sgst' => (float) $gstInvoices->sum('sgst_amount'),
            'igst' => (float) $gstInvoices->sum('igst_amount'),
            'total_tax' => (float) $gstInvoices->sum('tax_amount'),
            'b2b_count' => $gstInvoices->filter(fn ($i) => ! empty($i->customer?->gstin))->count(),
            'b2c_count' => $gstInvoices->filter(fn ($i) => empty($i->customer?->gstin))->count(),
        ];

        [$agingBuckets, $overdueCustomerAccounts] = $this->buildDueAgingData();

        return view('reports.index', compact(
            'start',
            'end',
            'salesRevenue',
            'otherIncome',
            'purchaseSpend',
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
            'overdueReceivables',
            'gstSummary',
            'gstInvoices',
            'agingBuckets',
            'overdueCustomerAccounts'
        ));
    }

    public function exportFinancialSummary(Request $request, SpreadsheetService $sheets, PdfInvoiceService $pdfService): StreamedResponse|Response
    {
        $start = $request->query('start_date', Carbon::now()->subMonths(5)->startOfMonth()->toDateString());
        $end = $request->query('end_date', Carbon::now()->toDateString());

        $sales = Sale::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('sale_date', [$start, $end])
            ->orderBy('sale_date')
            ->get();

        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'pdf') {
            $salesRevenue = (float) $sales->sum('total_amount');
            $otherIncome = (float) Income::where('status', 'received')->whereBetween('income_date', [$start, $end])->sum('amount');
            $expensesTotal = (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount');
            $totalRev = $salesRevenue + $otherIncome;
            $netProfit = $totalRev - $expensesTotal;
            $profitMargin = $totalRev > 0 ? round(($netProfit / $totalRev) * 100, 1) : 0;

            $pdfBinary = $pdfService->generateFinancialReportPdf([
                'start' => $start,
                'end' => $end,
                'salesRevenue' => $salesRevenue,
                'otherIncome' => $otherIncome,
                'expensesTotal' => $expensesTotal,
                'netProfit' => $netProfit,
                'profitMargin' => $profitMargin,
                'sales' => $sales,
            ]);

            return response($pdfBinary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"bizpilot_report_{$start}_to_{$end}.pdf\"",
                'Content-Length' => strlen($pdfBinary),
            ]);
        }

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

        if ($format === 'xlsx') {
            return $sheets->streamXlsx("bizpilot_report_{$start}_to_{$end}.xlsx", $headers, $rows, 'Sales Report');
        }

        return $sheets->streamCsv("bizpilot_report_{$start}_to_{$end}.csv", $headers, $rows);
    }

    public function exportGstr(Request $request, SpreadsheetService $sheets): StreamedResponse
    {
        $start = $request->query('start_date', Carbon::now()->subMonths(5)->startOfMonth()->toDateString());
        $end = $request->query('end_date', Carbon::now()->toDateString());

        $invoices = Invoice::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereDate('issue_date', '>=', $start)
            ->whereDate('issue_date', '<=', $end)
            ->orderBy('issue_date')
            ->get();

        $headers = [
            'Invoice Number', 'Issue Date', 'Customer Name', 'Customer GSTIN',
            'Supply Type', 'Place of Supply', 'Taxable Value', 'GST Rate (%)',
            'CGST', 'SGST', 'IGST', 'Total Tax', 'Invoice Value',
        ];

        $rows = $invoices->map(fn (Invoice $i) => [
            $i->invoice_number,
            $i->issue_date?->toDateString(),
            $i->customer?->name ?? 'Customer',
            $i->customer?->gstin ?: 'Unregistered (B2C)',
            $i->gst_type === 'inter_state' ? 'Inter-State (IGST)' : ($i->gst_type === 'intra_state' ? 'Intra-State (CGST+SGST)' : 'Zero Tax'),
            $i->place_of_supply ?: ($i->customer?->state ?: '-'),
            max(0, round((float) $i->subtotal - (float) $i->discount_amount, 2)),
            (float) $i->tax_rate,
            (float) $i->cgst_amount,
            (float) $i->sgst_amount,
            (float) $i->igst_amount,
            (float) $i->tax_amount,
            (float) $i->total_amount,
        ])->all();

        $format = strtolower((string) $request->query('format', 'csv'));
        if ($format === 'xlsx') {
            return $sheets->streamXlsx("bizpilot_gstr1_{$start}_to_{$end}.xlsx", $headers, $rows, 'GSTR-1 Register');
        }

        return $sheets->streamCsv("bizpilot_gstr1_{$start}_to_{$end}.csv", $headers, $rows);
    }

    public function sendBulkOverdueReminders(Request $request): RedirectResponse
    {
        $profile = BusinessProfile::current();
        $sym = $profile->currency_symbol ?? '₹';
        [, $overdueAccounts] = $this->buildDueAgingData($profile);

        if ($overdueAccounts->isEmpty()) {
            return back()->with('error', 'No overdue customer balances found right now.');
        }

        $emailsSent = 0;
        $whatsappSent = 0;
        $customersProcessed = 0;

        foreach ($overdueAccounts as $row) {
            /** @var Customer $cust */
            $cust = $row['customer'];
            $dueFormatted = $sym.number_format((float) $row['overdue_amount'], 2);
            $invList = implode(', ', array_slice($row['invoice_numbers'], 0, 4));
            $body = "Hi {$cust->name},\n\nThis is a friendly payment reminder from {$profile->business_name}.\nYou currently have an overdue balance of {$dueFormatted} across {$row['invoices_count']} invoice(s) ({$invList}).\n\nPlease clear the pending dues at your earliest convenience or download your account statement from our portal.";

            $waMsg = "Payment Reminder from {$profile->business_name}: Hello {$cust->name}, your overdue balance of {$dueFormatted} (Invoices: {$invList}) is pending for {$row['max_days_overdue']} day(s). Please arrange payment or reply for assistance.";
            if ($row['pay_url']) {
                $waMsg .= ' Pay via UPI: '.$row['pay_url'];
            }

            if (! empty($cust->email)) {
                $mailRes = MessagingService::dispatchEmailEvent(
                    'reminders',
                    $cust->email,
                    new CustomerUpdateMail(
                        mailSubject: "Payment Due Reminder ({$dueFormatted}) — {$profile->business_name}",
                        heading: 'Overdue Payment Reminder',
                        greetingName: $cust->name,
                        bodyText: $body,
                        actionLabel: $row['pay_url'] ? 'Pay Online / View Invoice' : 'Open Customer Portal',
                        actionUrl: $row['pay_url'] ?: url('/portal'),
                        profile: $profile
                    ),
                    "Overdue reminder for {$cust->name}",
                    $profile
                );
                if ($mailRes['ok']) {
                    $emailsSent++;
                }
            }

            $waRes = MessagingService::dispatchWhatsAppEvent(
                'reminders',
                $cust->phone,
                $waMsg,
                $cust->email,
                $cust->id,
                $profile
            );
            if ($waRes['sent']) {
                $whatsappSent++;
            }

            $customersProcessed++;
        }

        ActivityLog::record('reports', 'bulk_overdue_reminders', "Bulk overdue reminders processed for {$customersProcessed} customer(s): {$emailsSent} email(s), {$whatsappSent} WhatsApp message(s).");

        return back()->with('success', "Processed overdue reminders for {$customersProcessed} customer(s): {$emailsSent} email(s) dispatched, {$whatsappSent} WhatsApp alert(s) sent.");
    }

    /**
     * @return array{0: array<string, float>, 1: \Illuminate\Support\Collection}
     */
    private function buildDueAgingData(?BusinessProfile $profile = null): array
    {
        $profile ??= BusinessProfile::current();
        $sym = $profile->currency_symbol ?? '₹';
        $today = Carbon::today();

        $openInvoices = Invoice::with('customer')
            ->where('status', '!=', 'cancelled')
            ->whereRaw('total_amount > paid_amount')
            ->get();

        $buckets = [
            'current' => 0.0,
            'days_1_30' => 0.0,
            'days_31_60' => 0.0,
            'days_61_plus' => 0.0,
        ];

        $byCustomer = [];
        foreach ($openInvoices as $inv) {
            $dueAmt = $inv->balanceDue();
            if ($dueAmt <= 0.009) {
                continue;
            }

            $daysOver = 0;
            if ($inv->due_date && $inv->due_date->lt($today)) {
                $daysOver = (int) $inv->due_date->diffInDays($today);
            } elseif ($inv->status === 'overdue') {
                $daysOver = 1;
            }

            if ($daysOver <= 0) {
                $buckets['current'] += $dueAmt;
                continue;
            } elseif ($daysOver <= 30) {
                $buckets['days_1_30'] += $dueAmt;
            } elseif ($daysOver <= 60) {
                $buckets['days_31_60'] += $dueAmt;
            } else {
                $buckets['days_61_plus'] += $dueAmt;
            }

            if (! $inv->customer) {
                continue;
            }

            $cid = $inv->customer->id;
            if (! isset($byCustomer[$cid])) {
                $byCustomer[$cid] = [
                    'customer' => $inv->customer,
                    'invoices_count' => 0,
                    'invoice_numbers' => [],
                    'max_days_overdue' => 0,
                    'overdue_amount' => 0.0,
                    'pay_url' => null,
                ];
            }

            $byCustomer[$cid]['invoices_count']++;
            $byCustomer[$cid]['invoice_numbers'][] = $inv->invoice_number;
            $byCustomer[$cid]['overdue_amount'] += $dueAmt;
            $byCustomer[$cid]['max_days_overdue'] = max($byCustomer[$cid]['max_days_overdue'], $daysOver);
            if (! $byCustomer[$cid]['pay_url'] && $inv->payment_token) {
                $byCustomer[$cid]['pay_url'] = route('pay.show', $inv->payment_token);
            }
        }

        $accounts = collect($byCustomer)
            ->map(function (array $row) use ($profile, $sym) {
                $days = $row['max_days_overdue'];
                $row['bucket_label'] = $days <= 30 ? '1-30 Days' : ($days <= 60 ? '31-60 Days' : '61+ Days');
                $digits = UpiPaymentService::normalizeWhatsAppDigits((string) ($row['customer']->phone ?? ''));
                $text = "Payment Reminder from {$profile->business_name}: Hi {$row['customer']->name}, {$sym}".number_format($row['overdue_amount'], 2)." is overdue ({$days} day(s)).".($row['pay_url'] ? ' Pay online: '.$row['pay_url'] : '');
                $row['wa_link'] = $digits !== '' ? 'https://wa.me/'.$digits.'?text='.rawurlencode($text) : null;

                return $row;
            })
            ->sortByDesc('overdue_amount')
            ->values();

        return [$buckets, $accounts];
    }
}
