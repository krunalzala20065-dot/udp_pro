<?php

namespace App\Services;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AutomationEngineService
{
    public function runRule(AutomationRule $rule): AutomationLog
    {
        $now = Carbon::now();
        $affected = 0;
        $details = [];
        $summary = '';

        switch ($rule->trigger_type) {
            case 'low_stock':
                $overrideThreshold = $rule->condition_config['threshold'] ?? null;
                $query = Product::where('status', 'active')->where('type', 'product');
                if ($overrideThreshold !== null && is_numeric($overrideThreshold)) {
                    $query->where('stock_quantity', '<=', (int) $overrideThreshold);
                } else {
                    $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
                }
                $products = $query->get();
                $affected = $products->count();
                $details = $products->map(fn (Product $p) => [
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'stock' => $p->stock_quantity,
                    'threshold' => $p->low_stock_threshold,
                ])->values()->all();
                $summary = $affected > 0
                    ? "Detected {$affected} low-stock product(s) requiring restock."
                    : 'All active products are above stock thresholds.';
                if ($affected > 0) {
                    NotificationService::notify('low_stock', 'Low Stock Alert', $summary, route('products.index', ['filter' => 'low_stock']), null, $rule->business_id);
                }
                break;

            case 'overdue_invoice':
                $invoices = Invoice::with('customer')
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->whereDate('due_date', '<', $now->toDateString())
                    ->get();
                $affected = $invoices->count();
                foreach ($invoices as $invoice) {
                    $invoice->update(['status' => 'overdue']);
                    $details[] = [
                        'invoice_number' => $invoice->invoice_number,
                        'customer' => $invoice->customer?->name,
                        'due_date' => $invoice->due_date?->toDateString(),
                        'balance_due' => $invoice->balanceDue(),
                    ];
                }
                $summary = $affected > 0
                    ? "Marked {$affected} past-due invoice(s) as Overdue and queued follow-up."
                    : 'No past-due unpaid invoices found.';
                if ($affected > 0) {
                    NotificationService::notify('overdue_invoice', 'Overdue Invoices Escalated', $summary, route('invoices.index', ['status' => 'overdue']), null, $rule->business_id);
                }
                break;

            case 'payment_reminder':
                $upcomingCutoff = $now->copy()->addDays(3)->toDateString();
                $dueInvoices = Invoice::with('customer')
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->whereDate('due_date', '<=', $upcomingCutoff)
                    ->get();
                $affected = $dueInvoices->count();
                $profile = ($rule->business_id ? BusinessProfile::find($rule->business_id) : null) ?? BusinessProfile::current();
                $sym = $profile->currency_symbol ?: '₹';
                foreach ($dueInvoices as $invoice) {
                    $bal = $invoice->balanceDue();
                    $payUrl = route('pay.show', $invoice->ensurePaymentToken());
                    if ($invoice->customer?->email) {
                        MessagingService::dispatchEmailEvent(
                            'reminders',
                            $invoice->customer->email,
                            new CustomerUpdateMail(
                                "Payment Reminder: Invoice {$invoice->invoice_number}",
                                "Payment Reminder ({$sym}".number_format($bal, 2).')',
                                $invoice->customer->name ?: 'Customer',
                                "Friendly reminder for Invoice #{$invoice->invoice_number} due on ".($invoice->due_date?->format('d M Y') ?? 'today').".\nBalance Due: {$sym}".number_format($bal, 2),
                                'Pay Online via UPI QR',
                                $payUrl,
                                $profile
                            ),
                            "Payment reminder {$invoice->invoice_number}",
                            $profile
                        );
                    }
                    MessagingService::dispatchWhatsAppEvent(
                        'reminders',
                        $invoice->customer?->phone,
                        "Payment Reminder from {$profile->business_name}: Invoice {$invoice->invoice_number} balance {$sym}".number_format($bal, 2).". Pay via UPI QR: {$payUrl}",
                        $invoice->customer?->email,
                        $invoice->customer_id,
                        $profile
                    );
                    $details[] = [
                        'invoice_number' => $invoice->invoice_number,
                        'customer' => $invoice->customer?->name,
                        'email' => $invoice->customer?->email,
                        'due_date' => $invoice->due_date?->toDateString(),
                        'balance_due' => $bal,
                    ];
                }
                $summary = $affected > 0
                    ? "Prepared {$affected} payment reminder(s) for invoices due soon or overdue."
                    : 'No invoices require payment reminders today.';
                if ($affected > 0) {
                    NotificationService::notify('payment_reminder', 'Payment Reminders Dispatched', $summary, route('invoices.index'), null, $rule->business_id);
                }
                break;

            case 'vip_upgrade':
                $minSpent = (float) ($rule->condition_config['min_spent'] ?? 5000);
                $eligible = Customer::where('segment', '!=', 'vip')
                    ->withSum(['sales as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
                    ->get()
                    ->filter(fn ($c) => (float) ($c->total_spent ?? 0) >= $minSpent);

                foreach ($eligible as $customer) {
                    $customer->update(['segment' => 'vip']);
                    $details[] = [
                        'customer' => $customer->name,
                        'total_spent' => round((float) $customer->total_spent, 2),
                    ];
                }
                $affected = $eligible->count();
                $summary = $affected > 0
                    ? "Upgraded {$affected} customer(s) with >= {$minSpent} spend to VIP."
                    : "No new customers met the {$minSpent} VIP threshold.";
                break;

            case 'inactive_customer':
                $days = (int) ($rule->condition_config['inactive_days'] ?? 60);
                $cutoff = $now->copy()->subDays($days);
                $dormant = Customer::where('status', 'active')
                    ->whereDoesntHave('sales', fn ($q) => $q->where('sale_date', '>=', $cutoff->toDateString()))
                    ->get();
                $affected = $dormant->count();
                $details = $dormant->map(fn (Customer $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'email' => $c->email,
                    'segment' => $c->segment,
                ])->take(25)->values()->all();
                $summary = $affected > 0
                    ? "Flagged {$affected} active customer(s) with no orders in {$days}+ days."
                    : 'All active customers have recent order activity.';
                break;

            case 'overdue_ticket':
                if (Schema::hasTable('support_tickets')) {
                    $cutoff = $now->copy()->subHours(24);
                    $tickets = SupportTicket::whereIn('status', ['open', 'in_progress'])
                        ->whereNull('escalated_at')
                        ->where('created_at', '<=', $cutoff)
                        ->get();
                    $affected = $tickets->count();
                    foreach ($tickets as $t) {
                        $t->update(['escalated_at' => $now, 'priority' => $t->priority === 'low' ? 'high' : $t->priority]);
                        $details[] = ['ticket_number' => $t->ticket_number, 'subject' => $t->subject];
                    }
                    $summary = $affected > 0
                        ? "Escalated {$affected} overdue support ticket(s) waiting over 24h."
                        : 'All support tickets are within SLA.';
                    if ($affected > 0) {
                        NotificationService::notify('support_escalation', 'Overdue Support Tickets Escalated', $summary, route('admin.tickets'), null, $rule->business_id);
                    }
                }
                break;

            case 'unresolved_inquiry':
                if (Schema::hasTable('inquiries')) {
                    $cutoff = $now->copy()->subHours(24);
                    $inquiries = Inquiry::whereIn('status', ['new', 'in_review'])
                        ->where('created_at', '<=', $cutoff)
                        ->get();
                    $affected = $inquiries->count();
                    $details = $inquiries->map(fn (Inquiry $i) => ['inquiry_number' => $i->inquiry_number, 'email' => $i->email])->values()->all();
                    $summary = $affected > 0
                        ? "Detected {$affected} unresolved inquiry(ies) older than 24h."
                        : 'All recent inquiries have been addressed.';
                    if ($affected > 0) {
                        NotificationService::notify('inquiry_reminder', 'Unresolved Inquiries Pending', $summary, route('admin.inquiries'), null, $rule->business_id);
                    }
                }
                break;

            case 'followup_reminder':
                $tasks = Task::where('status', '!=', 'completed')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<=', $now->copy()->addDay()->toDateString())
                    ->get();
                $affected = $tasks->count();
                $details = $tasks->map(fn (Task $t) => ['title' => $t->title, 'due_date' => $t->due_date?->toDateString()])->values()->all();
                $summary = $affected > 0
                    ? "Found {$affected} follow-up task(s) due within 24 hours."
                    : 'No urgent follow-up tasks due today.';
                if ($affected > 0) {
                    NotificationService::notify('followup_reminder', 'Task & CRM Follow-Ups Due', $summary, route('tasks.index'), null, $rule->business_id);
                }
                break;

            case 'weekly_summary':
                $weekStart = $now->copy()->subDays(6)->toDateString();
                $rev = (float) Sale::where('status', '!=', 'cancelled')->whereDate('sale_date', '>=', $weekStart)->sum('total_amount');
                $orders = Sale::where('status', '!=', 'cancelled')->whereDate('sale_date', '>=', $weekStart)->count();
                $affected = 1;
                $details = ['week_revenue' => round($rev, 2), 'week_orders' => $orders];
                $summary = sprintf('Weekly summary: %d orders generating %.2f revenue.', $orders, $rev);
                NotificationService::notify('weekly_summary', 'Weekly Performance Summary', $summary, route('reports.index'), null, $rule->business_id);
                break;

            case 'daily_digest':
            default:
                $monthStart = $now->copy()->startOfMonth()->toDateString();
                $monthRevenue = (float) Sale::where('status', '!=', 'cancelled')
                    ->whereDate('sale_date', '>=', $monthStart)
                    ->sum('total_amount');
                $monthExpenses = (float) Expense::whereDate('expense_date', '>=', $monthStart)->sum('amount');
                $lowStock = Product::where('status', 'active')
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                    ->count();
                $overdue = Invoice::where('status', 'overdue')->count();
                $affected = 1;
                $details = [
                    'month_revenue' => round($monthRevenue, 2),
                    'month_expenses' => round($monthExpenses, 2),
                    'low_stock_count' => $lowStock,
                    'overdue_invoices' => $overdue,
                ];
                $summary = sprintf(
                    'Digest compiled: Month Rev %.2f, Expenses %.2f, Low Stock %d, Overdue %d.',
                    $monthRevenue,
                    $monthExpenses,
                    $lowStock,
                    $overdue
                );
                NotificationService::notify('daily_digest', 'Daily Operations Digest', $summary, route('dashboard'), null, $rule->business_id);
                break;
        }

        $rule->update([
            'last_run_at' => $now,
            'run_count' => $rule->run_count + 1,
        ]);

        $log = AutomationLog::create([
            'rule_id' => $rule->id,
            'status' => 'success',
            'summary' => $summary,
            'affected_count' => $affected,
            'details' => $details,
            'executed_at' => $now,
        ]);

        ActivityLog::record('automations', 'executed', "Automation '{$rule->name}' ran: {$summary}");

        return $log;
    }

    public function runAllActive(): array
    {
        $rules = AutomationRule::where('is_active', true)->get();
        $logs = [];
        foreach ($rules as $rule) {
            $logs[] = $this->runRule($rule);
        }

        return $logs;
    }
}
