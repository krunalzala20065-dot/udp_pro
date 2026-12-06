<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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
                $query = Product::where('status', 'active');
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

            case 'daily_digest':
            default:
                $monthStart = $now->copy()->startOfMonth()->toDateString();
                $monthRevenue = (float) DB::table('sales')
                    ->where('status', '!=', 'cancelled')
                    ->where('sale_date', '>=', $monthStart)
                    ->sum('total_amount');
                $monthExpenses = (float) Expense::where('expense_date', '>=', $monthStart)->sum('amount');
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

        ActivityLog::record('automation', 'rule_executed', "Executed automation '{$rule->name}': {$summary}");

        return $log;
    }

    /**
     * Execute all active automation rules and return the resulting logs.
     *
     * @return array<int, AutomationLog>
     */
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
