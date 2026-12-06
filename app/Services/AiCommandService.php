<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiCommandService
{
    public function __construct(
        private readonly AutomationEngineService $automationEngine
    ) {}

    /**
     * Process a natural-language command or question for the specified agent.
     *
     * @return array{reply: string, action_taken: ?string, payload: array}
     */
    public function handle(string $input, string $agentType = 'assistant'): array
    {
        $text = trim($input);
        $lower = strtolower($text);
        $profile = BusinessProfile::current();
        $sym = $profile->currency_symbol ?: '₹';

        // 1. Actionable Commands (work across assistant & matching specialized agents)
        if (preg_match('/^(create|add|new)\s+customer\b/i', $text)) {
            return $this->executeCreateCustomer($text);
        }

        if (preg_match('/^(record|add|create|log)\s+expense\b/i', $text)) {
            return $this->executeRecordExpense($text, $sym);
        }

        if (preg_match('/^(restock|add\s+stock)\b/i', $text)) {
            return $this->executeRestock($text);
        }

        if (preg_match('/\b(run|execute|trigger)\b.*\b(automation|automations|rules|tasks)\b/i', $lower)) {
            return $this->executeAutomations();
        }

        // 2. Specialized Agent Routing when inside Sales, Finance, or CRM agent
        if ($agentType === 'sales' && ! $this->isHelpQuery($lower)) {
            return $this->handleSalesAgent($lower, $sym);
        }
        if ($agentType === 'finance' && ! $this->isHelpQuery($lower)) {
            return $this->handleFinanceAgent($lower, $sym);
        }
        if ($agentType === 'crm' && ! $this->isHelpQuery($lower)) {
            return $this->handleCrmAgent($lower, $sym);
        }

        // 3. Natural-Language Queries for Main AI Assistant
        if ($this->isHelpQuery($lower)) {
            return $this->helpResponse($agentType, $sym);
        }

        if (str_contains($lower, 'low stock') || str_contains($lower, 'restock') || str_contains($lower, 'inventory')) {
            return $this->queryLowStock($sym);
        }

        if (str_contains($lower, 'overdue') || str_contains($lower, 'unpaid') || str_contains($lower, 'invoice') || str_contains($lower, 'receivable')) {
            return $this->queryInvoices($lower, $sym);
        }

        if (str_contains($lower, 'profit') || str_contains($lower, 'revenue') || str_contains($lower, 'expense') || str_contains($lower, 'cashflow') || str_contains($lower, 'finance')) {
            return $this->handleFinanceAgent($lower, $sym);
        }

        if (str_contains($lower, 'top customer') || str_contains($lower, 'best customer') || str_contains($lower, 'dormant') || str_contains($lower, 'vip') || str_contains($lower, 'crm') || str_contains($lower, 'customer')) {
            return $this->handleCrmAgent($lower, $sym);
        }

        if (str_contains($lower, 'sale') || str_contains($lower, 'order') || str_contains($lower, 'top product') || str_contains($lower, 'pipeline')) {
            return $this->handleSalesAgent($lower, $sym);
        }

        if (preg_match('/^(find|search|lookup)\s+(.+)/i', $text, $m)) {
            return $this->globalSearchReply(trim($m[2]), $sym);
        }

        // Fallback: Executive Business Snapshot
        return $this->executiveSummary($sym);
    }

    /**
     * Build live KPI & insight cards for the Specialized AI Agents hub.
     */
    public function getAgentSnapshots(): array
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $prevMonthStart = $now->copy()->subMonth()->startOfMonth()->toDateString();
        $prevMonthEnd = $now->copy()->subMonth()->endOfMonth()->toDateString();

        // Sales Agent metrics
        $thisMonthSales = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $prevMonthSales = (float) Sale::where('status', '!=', 'cancelled')->whereBetween('sale_date', [$prevMonthStart, $prevMonthEnd])->sum('total_amount');
        $pendingOrders = Sale::where('status', 'pending')->count();
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'cancelled')
            ->select('sale_items.product_name', DB::raw('SUM(sale_items.quantity) as qty'), DB::raw('SUM(sale_items.total_price) as revenue'))
            ->groupBy('sale_items.product_name')
            ->orderByDesc('revenue')
            ->limit(4)
            ->get();

        // Finance Agent metrics
        $totalInvoiced = (float) Invoice::where('status', '!=', 'cancelled')->sum('total_amount');
        $totalPaid = (float) Invoice::where('status', '!=', 'cancelled')->sum('paid_amount');
        $overdueAmount = (float) Invoice::where('status', 'overdue')->sum(DB::raw('total_amount - paid_amount'));
        $overdueCount = Invoice::where('status', 'overdue')->count();
        $totalExpenses = (float) Expense::sum('amount');
        $totalRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $collectionRate = $totalInvoiced > 0 ? round(($totalPaid / $totalInvoiced) * 100, 1) : 100.0;

        // CRM Agent metrics
        $totalCustomers = Customer::count();
        $vipCount = Customer::where('segment', 'vip')->count();
        $dormantCustomers = Customer::where('status', 'active')
            ->whereDoesntHave('sales', fn ($q) => $q->where('sale_date', '>=', $now->copy()->subDays(45)->toDateString()))
            ->limit(4)
            ->get();
        $topCustomers = Customer::withSum(['sales as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
            ->orderByDesc('total_spent')
            ->limit(4)
            ->get();

        return [
            'sales' => [
                'month_sales' => $thisMonthSales,
                'prev_month_sales' => $prevMonthSales,
                'pending_orders' => $pendingOrders,
                'top_products' => $topProducts,
            ],
            'finance' => [
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'net_profit' => $totalRevenue - $totalExpenses,
                'collection_rate' => $collectionRate,
                'overdue_amount' => $overdueAmount,
                'overdue_count' => $overdueCount,
            ],
            'crm' => [
                'total_customers' => $totalCustomers,
                'vip_count' => $vipCount,
                'dormant_customers' => $dormantCustomers,
                'top_customers' => $topCustomers,
            ],
        ];
    }

    private function executeCreateCustomer(string $text): array
    {
        $email = null;
        if (preg_match('/email\s+([^\s,;]+)/i', $text, $m)) {
            $email = filter_var($m[1], FILTER_VALIDATE_EMAIL) ?: null;
        } elseif (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $m)) {
            $email = $m[0];
        }

        $phone = null;
        if (preg_match('/phone\s+([+0-9\-().]{6,20})/i', $text, $m)) {
            $phone = $m[1];
        }

        $segment = 'regular';
        if (preg_match('/segment\s+(vip|enterprise|regular|lead)/i', $text, $m)) {
            $segment = strtolower($m[1]);
        }

        $company = null;
        if (preg_match('/company\s+"([^"]+)"/i', $text, $m)) {
            $company = $m[1];
        }

        // Extract name between "customer" and the first attribute keyword
        $clean = preg_replace('/^(create|add|new)\s+customer\s+/i', '', $text) ?? '';
        $namePart = preg_split('/\b(email|phone|segment|company)\b/i', $clean)[0] ?? '';
        $name = trim($namePart, " \t\n\r\"',:-");

        if ($name === '') {
            return [
                'reply' => "Please specify a customer name. Example:\n`create customer Priya Sharma email priya@acme.com phone 555-0192 segment vip`",
                'action_taken' => null,
                'payload' => [],
            ];
        }

        if ($email && Customer::where('email', $email)->exists()) {
            return [
                'reply' => "A customer with email **{$email}** already exists in CRM.",
                'action_taken' => null,
                'payload' => [],
            ];
        }

        $customer = Customer::create([
            'name' => $name,
            'company' => $company,
            'email' => $email,
            'phone' => $phone,
            'segment' => $segment,
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('ai_assistant', 'customer_created', "AI created customer '{$customer->name}' (#{$customer->id}).");

        return [
            'reply' => "Created customer **{$customer->name}** (ID #{$customer->id}, Segment: `".strtoupper($customer->segment)."`)"
                .($customer->email ? ", Email: {$customer->email}" : '')
                .($customer->phone ? ", Phone: {$customer->phone}" : '').'.',
            'action_taken' => 'customer_created',
            'payload' => [
                'customer_id' => $customer->id,
                'url' => route('customers.show', $customer),
                'label' => 'View Customer Profile',
            ],
        ];
    }

    private function executeRecordExpense(string $text, string $sym): array
    {
        if (! preg_match('/[$₹€£]?\s*([0-9]+(?:\.[0-9]{1,2})?)/', $text, $amtMatch)) {
            return [
                'reply' => "Please provide an expense amount. Example:\n`record expense 250 for AWS Cloud Hosting category software`",
                'action_taken' => null,
                'payload' => [],
            ];
        }

        $amount = (float) $amtMatch[1];
        if ($amount <= 0) {
            return [
                'reply' => 'Expense amount must be greater than zero.',
                'action_taken' => null,
                'payload' => [],
            ];
        }

        $category = 'operations';
        if (preg_match('/category\s+([a-z_]+)/i', $text, $catMatch)) {
            $cand = strtolower($catMatch[1]);
            if (in_array($cand, Expense::CATEGORIES, true)) {
                $category = $cand;
            }
        }

        $title = 'AI Logged Expense';
        if (preg_match('/\bfor\s+(.+?)(?:\s+category\b|$)/i', $text, $titleMatch)) {
            $title = trim($titleMatch[1], " \"'");
        }

        $expense = Expense::create([
            'expense_number' => 'EXP-'.date('Y').'-'.strtoupper(Str::random(5)),
            'category' => $category,
            'title' => $title,
            'amount' => $amount,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
            'notes' => 'Recorded via BizPilot AI Assistant',
            'user_id' => auth()->id(),
        ]);

        ActivityLog::record('ai_assistant', 'expense_recorded', "AI recorded expense {$expense->expense_number} ({$amount}).");

        return [
            'reply' => "Recorded expense **{$expense->expense_number}**: **{$expense->title}** for **{$sym}".number_format($amount, 2)."** under category `{$category}`.",
            'action_taken' => 'expense_recorded',
            'payload' => [
                'expense_id' => $expense->id,
                'url' => route('finance.index'),
                'label' => 'Open Finance Ledger',
            ],
        ];
    }

    private function executeRestock(string $text): array
    {
        if (! preg_match('/\b([A-Za-z0-9\-_]{3,})\b.*\b(\d+)\b|\b(\d+)\b.*\b([A-Za-z0-9\-_]{3,})\b/', $text, $m)) {
            return [
                'reply' => "Specify SKU and quantity. Example:\n`restock SKU-1001 by 25`",
                'action_taken' => null,
                'payload' => [],
            ];
        }

        // Try finding a matching SKU token
        preg_match_all('/[A-Za-z0-9\-_]+/', $text, $tokens);
        $product = null;
        $qty = 0;
        foreach ($tokens[0] as $tok) {
            if (is_numeric($tok)) {
                $qty = (int) $tok;
            } else {
                $found = Product::where('sku', $tok)->first();
                if ($found) {
                    $product = $found;
                }
            }
        }

        if (! $product || $qty <= 0) {
            return [
                'reply' => 'Could not match both a valid SKU and positive quantity. Example: `restock BP-1001 by 20`.',
                'action_taken' => null,
                'payload' => [],
            ];
        }

        $prev = $product->stock_quantity;
        $product->increment('stock_quantity', $qty);
        $product->refresh();

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'type' => 'in',
            'quantity' => $qty,
            'previous_stock' => $prev,
            'new_stock' => $product->stock_quantity,
            'reference' => 'AI-RESTOCK',
            'notes' => 'Restocked via AI Assistant command',
        ]);

        return [
            'reply' => "Restocked **{$product->name}** (`{$product->sku}`): **+{$qty}** {$product->unit}. Stock updated from {$prev} to **{$product->stock_quantity}**.",
            'action_taken' => 'stock_updated',
            'payload' => [
                'product_id' => $product->id,
                'url' => route('products.index'),
                'label' => 'View Inventory',
            ],
        ];
    }

    private function executeAutomations(): array
    {
        $logs = $this->automationEngine->runAllActive();
        if (count($logs) === 0) {
            return [
                'reply' => 'There are no active automation rules enabled right now.',
                'action_taken' => null,
                'payload' => [],
            ];
        }

        $lines = array_map(fn ($l) => "- **{$l->rule?->name}**: {$l->summary}", $logs);

        return [
            'reply' => "Executed **".count($logs)."** active automation rule(s):\n".implode("\n", $lines),
            'action_taken' => 'automations_executed',
            'payload' => [
                'url' => route('automations.index'),
                'label' => 'View Automation Logs',
            ],
        ];
    }

    private function queryLowStock(string $sym): array
    {
        $items = Product::where('status', 'active')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(10)
            ->get();

        if ($items->isEmpty()) {
            return [
                'reply' => 'All active inventory items are currently above their low-stock thresholds.',
                'action_taken' => null,
                'payload' => ['url' => route('products.index'), 'label' => 'View Inventory'],
            ];
        }

        $lines = $items->map(fn (Product $p) => sprintf(
            "- **%s** (`%s`): **%d** %s left (threshold %d) — Unit Cost %s%s",
            $p->name,
            $p->sku,
            $p->stock_quantity,
            $p->unit,
            $p->low_stock_threshold,
            $sym,
            number_format((float) $p->cost_price, 2)
        ))->implode("\n");

        return [
            'reply' => "Found **{$items->count()}** low-stock item(s):\n{$lines}\n\nTip: You can type `restock {$items->first()->sku} by 25` to restock immediately.",
            'action_taken' => null,
            'payload' => ['url' => route('products.index', ['filter' => 'low_stock']), 'label' => 'Open Low Stock Filter'],
        ];
    }

    private function queryInvoices(string $lower, string $sym): array
    {
        $query = Invoice::with('customer');
        if (str_contains($lower, 'overdue')) {
            $query->where('status', 'overdue');
            $heading = 'Overdue Invoices';
        } else {
            $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
            $heading = 'Unpaid & Overdue Invoices';
        }

        $invoices = $query->orderBy('due_date')->limit(8)->get();
        if ($invoices->isEmpty()) {
            return [
                'reply' => "Great news — there are currently no {$heading}!",
                'action_taken' => null,
                'payload' => ['url' => route('invoices.index'), 'label' => 'View Invoices'],
            ];
        }

        $totalDue = $invoices->sum(fn (Invoice $i) => $i->balanceDue());
        $lines = $invoices->map(fn (Invoice $i) => sprintf(
            "- **%s** (%s) — Due %s — Balance: **%s%s** [`%s`]",
            $i->invoice_number,
            $i->customer?->name ?? 'Customer',
            $i->due_date?->format('M d, Y') ?? '-',
            $sym,
            number_format($i->balanceDue(), 2),
            strtoupper($i->status)
        ))->implode("\n");

        return [
            'reply' => "**{$heading}** ({$invoices->count()} shown, Balance Due: **{$sym}".number_format($totalDue, 2)."**):\n{$lines}",
            'action_taken' => null,
            'payload' => ['url' => route('invoices.index'), 'label' => 'Manage Billing'],
        ];
    }

    private function handleSalesAgent(string $lower, string $sym): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthSales = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $totalOrders = Sale::where('status', '!=', 'cancelled')->count();
        $avgOrder = $totalOrders > 0 ? (float) Sale::where('status', '!=', 'cancelled')->avg('total_amount') : 0;
        $pendingCount = Sale::where('status', 'pending')->count();

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'cancelled')
            ->select('sale_items.product_name', DB::raw('SUM(sale_items.quantity) as qty'), DB::raw('SUM(sale_items.total_price) as rev'))
            ->groupBy('sale_items.product_name')
            ->orderByDesc('rev')
            ->limit(3)
            ->get();

        $prodLines = $topProducts->map(fn ($p) => "- **{$p->product_name}**: {$p->qty} units ({$sym}".number_format((float) $p->rev, 2).")")->implode("\n");

        $reply = "**Sales AI Agent Report**\n"
            ."- This Month Sales: **{$sym}".number_format($monthSales, 2)."**\n"
            ."- Average Order Value: **{$sym}".number_format($avgOrder, 2)."** across {$totalOrders} active orders\n"
            ."- Pending Orders to Confirm: **{$pendingCount}**\n\n"
            ."**Top Revenue Drivers:**\n".($prodLines ?: '- No sales recorded yet.');

        return [
            'reply' => $reply,
            'action_taken' => null,
            'payload' => ['url' => route('sales.index'), 'label' => 'Open Sales Pipeline'],
        ];
    }

    private function handleFinanceAgent(string $lower, string $sym): array
    {
        $revenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $collected = (float) Payment::where('status', 'completed')->sum('amount');
        $expenses = (float) Expense::sum('amount');
        $netProfit = $revenue - $expenses;
        $margin = $revenue > 0 ? round(($netProfit / $revenue) * 100, 1) : 0;
        $receivables = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_amount - paid_amount'));

        $topExpenseCat = Expense::select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->first();

        $reply = "**Finance AI Agent Analysis**\n"
            ."- Total Gross Sales Revenue: **{$sym}".number_format($revenue, 2)."**\n"
            ."- Total Cash Collected: **{$sym}".number_format($collected, 2)."**\n"
            ."- Outstanding Receivables: **{$sym}".number_format($receivables, 2)."**\n"
            ."- Total Operating Expenses: **{$sym}".number_format($expenses, 2)."**\n"
            ."- Net Profit: **{$sym}".number_format($netProfit, 2)."** (Margin: **{$margin}%**)\n"
            .($topExpenseCat ? "- Largest Cost Center: `".strtoupper($topExpenseCat->category)."` ({$sym}".number_format((float) $topExpenseCat->total, 2).')' : '');

        return [
            'reply' => $reply,
            'action_taken' => null,
            'payload' => ['url' => route('finance.index'), 'label' => 'Open Finance & Payments'],
        ];
    }

    private function handleCrmAgent(string $lower, string $sym): array
    {
        $total = Customer::count();
        $vip = Customer::where('segment', 'vip')->count();
        $top = Customer::withSum(['sales as spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
            ->orderByDesc('spent')
            ->limit(3)
            ->get();

        $dormantCount = Customer::where('status', 'active')
            ->whereDoesntHave('sales', fn ($q) => $q->where('sale_date', '>=', now()->subDays(45)->toDateString()))
            ->count();

        $topLines = $top->map(fn (Customer $c) => sprintf(
            "- **%s** (`%s`) — Lifetime Spend: **%s%s**",
            $c->name,
            strtoupper($c->segment),
            $sym,
            number_format((float) ($c->spent ?? 0), 2)
        ))->implode("\n");

        return [
            'reply' => "**CRM AI Agent Intelligence**\n"
                ."- Active Customer Base: **{$total}** ({$vip} VIP accounts)\n"
                ."- Dormant Accounts (45+ days without order): **{$dormantCount}**\n\n"
                ."**Top Customers by Lifetime Value:**\n".($topLines ?: '- No customer records yet.'),
            'action_taken' => null,
            'payload' => ['url' => route('customers.index'), 'label' => 'Open CRM Directory'],
        ];
    }

    private function globalSearchReply(string $term, string $sym): array
    {
        $customers = Customer::where('name', 'like', "%{$term}%")
            ->orWhere('company', 'like', "%{$term}%")
            ->limit(4)->get();
        $products = Product::where('name', 'like', "%{$term}%")
            ->orWhere('sku', 'like', "%{$term}%")
            ->limit(4)->get();

        $parts = [];
        if ($customers->isNotEmpty()) {
            $parts[] = "**Customers:**\n".$customers->map(fn ($c) => "- {$c->name} ({$c->email})")->implode("\n");
        }
        if ($products->isNotEmpty()) {
            $parts[] = "**Products:**\n".$products->map(fn ($p) => "- {$p->name} (`{$p->sku}`): {$p->stock_quantity} in stock @ {$sym}".number_format((float) $p->selling_price, 2))->implode("\n");
        }

        return [
            'reply' => $parts ? implode("\n\n", $parts) : "No customers or products matched **\"{$term}\"**.",
            'action_taken' => null,
            'payload' => [],
        ];
    }

    private function executiveSummary(string $sym): array
    {
        $customers = Customer::count();
        $lowStock = Product::where('status', 'active')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $overdue = Invoice::where('status', 'overdue')->count();
        $revenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');

        return [
            'reply' => "**BizPilot Live Executive Snapshot**\n"
                ."- Total Revenue: **{$sym}".number_format($revenue, 2)."**\n"
                ."- Total Customers: **{$customers}**\n"
                ."- Low Stock Alerts: **{$lowStock}**\n"
                ."- Overdue Invoices: **{$overdue}**\n\n"
                ."Ask me things like `show low stock`, `overdue invoices`, `create customer ...`, `record expense ...`, or type `help`.",
            'action_taken' => null,
            'payload' => ['url' => route('dashboard'), 'label' => 'Go to Dashboard'],
        ];
    }

    private function isHelpQuery(string $lower): bool
    {
        return in_array($lower, ['help', 'commands', 'what can you do', '?'], true) || str_contains($lower, 'help');
    }

    private function helpResponse(string $agentType, string $sym): array
    {
        return [
            'reply' => "**BizPilot AI Command Guide** (Active Agent: `".strtoupper($agentType)."`)\n"
                ."You can run real database queries and actions using natural language:\n"
                ."- `show low stock products`\n"
                ."- `show overdue invoices`\n"
                ."- `revenue and net profit summary`\n"
                ."- `top customers by spending`\n"
                ."- `create customer Acme Labs email team@acme.io phone 555-0140 segment enterprise`\n"
                ."- `record expense 450 for Cloud Infrastructure category software`\n"
                ."- `restock BP-1001 by 25`\n"
                ."- `run automation rules`",
            'action_taken' => null,
            'payload' => [],
        ];
    }
}
