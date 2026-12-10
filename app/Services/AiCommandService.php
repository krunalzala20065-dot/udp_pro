<?php

namespace App\Services;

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
use App\Models\StockMovement;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiCommandService
{
    public function __construct(
        private readonly AutomationEngineService $automationEngine
    ) {}

    public static function providerStatus(): array
    {
        $provider = strtolower((string) config('services.ai.provider', 'local'));
        $apiKey = (string) config('services.ai.api_key', '');
        $model = (string) config('services.ai.model', 'gpt-4o-mini');
        $externalReady = $provider !== 'local' && $apiKey !== '';

        return [
            'provider' => $provider,
            'model' => $model,
            'external_ready' => $externalReady,
            'label' => $externalReady
                ? strtoupper($provider)." ({$model}) Connected"
                : 'Built-in Hindi/English Operations Engine (No external AI API key configured)',
        ];
    }

    /**
     * Process a natural-language command or question (English / Hindi / Hinglish).
     * Mutating commands ALWAYS return a pending confirmation payload first.
     *
     * @return array{reply: string, action_taken: ?string, action_status: ?string, payload: array, pending_action: ?array}
     */
    public function handle(string $input, string $agentType = 'assistant'): array
    {
        $text = trim($input);
        $lower = strtolower($text);
        $profile = BusinessProfile::current();
        $sym = $profile->currency_symbol ?: '₹';

        // 1. Mutating Action Commands -> Stage for User Confirmation first
        if (preg_match('/^(create|add|new|naya|jodo)\s+(customer|grahak)\b/i', $text)
            || preg_match('/^(customer|grahak)\s+(jodo|banao|add)\b/i', $text)) {
            return $this->stageCreateCustomer($text);
        }

        if (preg_match('/^(record|add|create|log|likho)\s+(expense|kharcha)\b/i', $text)
            || preg_match('/^(kharcha|expense)\s+(likho|add|jodo)\b/i', $text)) {
            return $this->stageRecordExpense($text, $sym);
        }

        if (preg_match('/^(record|add|create|log|likho)\s+(income|aamadani)\b/i', $text)
            || preg_match('/^(aamadani|income)\s+(likho|add|jodo)\b/i', $text)) {
            return $this->stageRecordIncome($text, $sym);
        }

        if (preg_match('/^(restock|add\s+stock|stock\s+badhao)\b/i', $text)) {
            return $this->stageRestock($text);
        }

        if (preg_match('/\b(run|execute|trigger|chalao)\b.*\b(automation|automations|rules|tasks)\b/i', $lower)) {
            return $this->stageRunAutomations();
        }

        // 2. Specialized Agent Routing
        if ($agentType === 'sales' && ! $this->isHelpQuery($lower)) {
            return $this->handleSalesAgent($lower, $sym);
        }
        if ($agentType === 'finance' && ! $this->isHelpQuery($lower)) {
            return $this->handleFinanceAgent($lower, $sym);
        }
        if ($agentType === 'crm' && ! $this->isHelpQuery($lower)) {
            return $this->handleCrmAgent($lower, $sym);
        }
        if ($agentType === 'inventory' && ! $this->isHelpQuery($lower)) {
            return $this->handleInventoryAgent($lower, $sym);
        }

        // 3. Natural-Language Read Queries (English + Hindi/Hinglish)
        if ($this->isHelpQuery($lower)) {
            return $this->helpResponse($agentType, $sym);
        }

        if (str_contains($lower, 'low stock') || str_contains($lower, 'kam stock') || str_contains($lower, 'stock kam') || str_contains($lower, 'restock') || str_contains($lower, 'inventory') || str_contains($lower, 'maal')) {
            return $this->queryLowStock($sym);
        }

        if (str_contains($lower, 'overdue') || str_contains($lower, 'unpaid') || str_contains($lower, 'invoice') || str_contains($lower, 'receivable') || str_contains($lower, 'baki') || str_contains($lower, 'udhar') || str_contains($lower, 'bill')) {
            return $this->queryInvoices($lower, $sym);
        }

        if (str_contains($lower, 'profit') || str_contains($lower, 'munafa') || str_contains($lower, 'revenue') || str_contains($lower, 'expense') || str_contains($lower, 'kharcha') || str_contains($lower, 'cashflow') || str_contains($lower, 'finance') || str_contains($lower, 'aamadani')) {
            return $this->handleFinanceAgent($lower, $sym);
        }

        if (str_contains($lower, 'top customer') || str_contains($lower, 'best customer') || str_contains($lower, 'dormant') || str_contains($lower, 'vip') || str_contains($lower, 'crm') || str_contains($lower, 'customer') || str_contains($lower, 'grahak')) {
            return $this->handleCrmAgent($lower, $sym);
        }

        if (str_contains($lower, 'sale') || str_contains($lower, 'bikri') || str_contains($lower, 'order') || str_contains($lower, 'top product') || str_contains($lower, 'pipeline') || str_contains($lower, 'aaj')) {
            return $this->handleSalesAgent($lower, $sym);
        }

        if (preg_match('/^(find|search|lookup|khojo|dhundo)\s+(.+)/i', $text, $m)) {
            return $this->globalSearchReply(trim($m[2]), $sym);
        }

        // Optional external LLM enrichment for open-ended questions when configured in .env
        $external = $this->tryExternalAi($text, $agentType, $sym);
        if ($external !== null) {
            return [
                'reply' => $external,
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        return $this->executiveSummary($sym);
    }

    /**
     * Execute a previously staged pending AI action after explicit user confirmation.
     *
     * @return array{reply: string, action_taken: ?string, payload: array}
     */
    public function executeConfirmedAction(array $pendingAction): array
    {
        $type = $pendingAction['type'] ?? '';
        $params = $pendingAction['params'] ?? [];
        $sym = BusinessProfile::current()->currency_symbol ?: '₹';

        return match ($type) {
            'create_customer' => $this->commitCreateCustomer($params),
            'record_expense' => $this->commitRecordExpense($params, $sym),
            'record_income' => $this->commitRecordIncome($params, $sym),
            'restock_product' => $this->commitRestock($params),
            'run_automations' => $this->commitRunAutomations(),
            'create_task' => $this->commitCreateTask($params),
            default => [
                'reply' => 'Unknown action type or expired confirmation payload.',
                'action_taken' => null,
                'payload' => [],
            ],
        };
    }

    /**
     * Scan an uploaded Receipt/Bill (Image via OpenAI/Gemini Vision, PDF text, or TXT/CSV) into structured fields.
     */
    public function parseReceiptUpload(UploadedFile $file, string $caption = ''): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $extracted = trim($caption);

        if (in_array($ext, ['txt', 'csv'], true)) {
            $rawFile = (string) @file_get_contents($file->getRealPath());
            $extracted = trim($rawFile."\n".$caption);
        } elseif ($ext === 'pdf') {
            $pdfRaw = (string) @file_get_contents($file->getRealPath());
            preg_match_all('/\(([^\(\)]{2,120})\)/', $pdfRaw, $m);
            $pdfText = implode(' ', $m[1] ?? []);
            $extracted = trim($pdfText."\n".$caption);
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $visionJson = $this->tryExternalVisionReceipt($file, $caption);
            if ($visionJson !== null) {
                return $visionJson;
            }
            if ($extracted === '') {
                $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extracted = 'Expense receipt '.str_replace(['_', '-'], ' ', $base);
            }
        }

        if ($extracted === '') {
            $extracted = 'Expense receipt '.$file->getClientOriginalName();
        }

        $parsed = $this->parseDataEntry($extracted);
        $parsed['ocr_text'] = $extracted;

        return $parsed;
    }

    private function tryExternalVisionReceipt(UploadedFile $file, string $caption): ?array
    {
        $provider = strtolower((string) config('services.ai.provider', 'local'));
        $apiKey = (string) config('services.ai.api_key', '');
        if ($provider === 'local' || $apiKey === '') {
            return null;
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        $b64 = base64_encode((string) @file_get_contents($file->getRealPath()));
        $prompt = 'Extract receipt/invoice details strictly as JSON with keys: entity ("expense"|"income"|"customer"), title, category, amount (number), vendor, date (YYYY-MM-DD), summary. Extra note: '.$caption;

        try {
            $rawJson = null;
            if ($provider === 'openai') {
                $baseUrl = rtrim((string) config('services.ai.base_url', 'https://api.openai.com/v1'), '/');
                $res = Http::withToken($apiKey)->timeout(15)->post($baseUrl.'/chat/completions', [
                    'model' => config('services.ai.model', 'gpt-4o-mini'),
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $prompt],
                            ['type' => 'image_url', 'image_url' => ['url' => "data:{$mime};base64,{$b64}"]],
                        ],
                    ]],
                ]);
                if ($res->successful()) {
                    $rawJson = (string) $res->json('choices.0.message.content');
                }
            } elseif ($provider === 'gemini') {
                $model = config('services.ai.model', 'gemini-2.0-flash');
                $res = Http::timeout(15)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [[
                        'parts' => [
                            ['text' => $prompt],
                            ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
                        ],
                    ]],
                ]);
                if ($res->successful()) {
                    $rawJson = (string) $res->json('candidates.0.content.parts.0.text');
                }
            }

            if ($rawJson && preg_match('/\{.*\}/s', $rawJson, $jm)) {
                $decoded = json_decode($jm[0], true);
                if (is_array($decoded) && isset($decoded['amount'])) {
                    $entity = ($decoded['entity'] ?? 'expense') === 'income' ? 'income' : 'expense';
                    if ($entity === 'income') {
                        return [
                            'entity' => 'income',
                            'label' => 'AI Vision Scanned Income',
                            'ocr_text' => $decoded['summary'] ?? $rawJson,
                            'fields' => [
                                'title' => (string) ($decoded['title'] ?? 'Scanned Receipt Income'),
                                'category' => in_array($decoded['category'] ?? '', Income::CATEGORIES, true) ? $decoded['category'] : 'service',
                                'amount' => (float) $decoded['amount'],
                                'source' => (string) ($decoded['vendor'] ?? 'Client'),
                                'income_date' => (string) ($decoded['date'] ?? now()->toDateString()),
                            ],
                        ];
                    }

                    return [
                        'entity' => 'expense',
                        'label' => 'AI Vision Scanned Expense Bill',
                        'ocr_text' => $decoded['summary'] ?? $rawJson,
                        'fields' => [
                            'title' => (string) ($decoded['title'] ?? 'Scanned Receipt Expense'),
                            'category' => in_array($decoded['category'] ?? '', Expense::CATEGORIES, true) ? $decoded['category'] : 'operations',
                            'amount' => (float) $decoded['amount'],
                            'vendor' => (string) ($decoded['vendor'] ?? ''),
                            'expense_date' => (string) ($decoded['date'] ?? now()->toDateString()),
                        ],
                    ];
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Parse raw unstructured English/Hindi text into structured records for AI Smart Data Entry.
     */
    public function parseDataEntry(string $rawText): array
    {
        $text = trim($rawText);
        $lower = strtolower($text);

        // Detect Expense
        if (str_contains($lower, 'expense') || str_contains($lower, 'kharcha') || str_contains($lower, 'paid for') || str_contains($lower, 'rent') || str_contains($lower, 'bill') || str_contains($lower, 'courier')) {
            preg_match('/[₹$Rs\.]*\s*([0-9]+(?:\.[0-9]{1,2})?)/i', $text, $amtM);
            $amount = isset($amtM[1]) ? (float) $amtM[1] : 0;
            $category = 'operations';
            foreach (Expense::CATEGORIES as $cat) {
                if (str_contains($lower, $cat)) {
                    $category = $cat;
                    break;
                }
            }
            $title = trim(preg_replace('/(record|add|expense|kharcha|[₹$]?[0-9]+(?:\.[0-9]{1,2})?)/i', '', $text), " ,.:-");

            return [
                'entity' => 'expense',
                'label' => 'Operating Expense Entry',
                'fields' => [
                    'title' => $title ?: 'Business Expense',
                    'category' => $category,
                    'amount' => $amount,
                    'vendor' => '',
                    'expense_date' => now()->toDateString(),
                ],
            ];
        }

        // Detect Income
        if (str_contains($lower, 'income') || str_contains($lower, 'aamadani') || str_contains($lower, 'received') || str_contains($lower, 'consulting')) {
            preg_match('/[₹$Rs\.]*\s*([0-9]+(?:\.[0-9]{1,2})?)/i', $text, $amtM);
            $amount = isset($amtM[1]) ? (float) $amtM[1] : 0;
            $title = trim(preg_replace('/(record|add|income|aamadani|received|[₹$]?[0-9]+(?:\.[0-9]{1,2})?)/i', '', $text), " ,.:-");

            return [
                'entity' => 'income',
                'label' => 'Business Income Entry',
                'fields' => [
                    'title' => $title ?: 'Service Income',
                    'category' => 'service',
                    'amount' => $amount,
                    'source' => 'Client',
                    'income_date' => now()->toDateString(),
                ],
            ];
        }

        // Detect Task
        if (str_contains($lower, 'task') || str_contains($lower, 'follow up') || str_contains($lower, 'followup') || str_contains($lower, 'remind') || str_contains($lower, 'kaam')) {
            $title = trim(preg_replace('/^(task|remind|follow\s*up|kaam)\s*:?/i', '', $text));

            return [
                'entity' => 'task',
                'label' => 'Operational Task',
                'fields' => [
                    'title' => $title ?: $text,
                    'priority' => str_contains($lower, 'urgent') || str_contains($lower, 'high') ? 'high' : 'medium',
                    'due_date' => now()->addDays(2)->toDateString(),
                ],
            ];
        }

        // Default: Customer Lead / Contact extraction
        $email = '';
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $em)) {
            $email = $em[0];
        }
        $phone = '';
        if (preg_match('/(\+?\d[\d\-\s]{7,15}\d)/', $text, $pm)) {
            $phone = trim($pm[1]);
        }
        $segment = 'regular';
        foreach (Customer::SEGMENTS as $seg) {
            if (str_contains($lower, $seg)) {
                $segment = $seg;
                break;
            }
        }
        $cleanedName = trim(str_replace([$email, $phone], '', $text));
        $cleanedName = trim(preg_replace('/\b(customer|grahak|vip|enterprise|regular|lead|email|phone|call)\b/i', '', $cleanedName), " ,.:;-");
        $parts = array_values(array_filter(array_map('trim', explode(',', $cleanedName))));

        return [
            'entity' => 'customer',
            'label' => 'CRM Customer Record',
            'fields' => [
                'name' => $parts[0] ?? ($cleanedName ?: 'New Customer'),
                'company' => $parts[1] ?? '',
                'email' => $email,
                'phone' => $phone,
                'segment' => $segment,
            ],
        ];
    }

    /**
     * Generate comprehensive AI Business Health Analysis from live MySQL data.
     */
    public function generateBusinessAnalysis(): array
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $prevStart = $now->copy()->subMonth()->startOfMonth()->toDateString();
        $prevEnd = $now->copy()->subMonth()->endOfMonth()->toDateString();

        $salesRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $otherIncome = class_exists(Income::class) ? (float) Income::where('status', 'received')->sum('amount') : 0;
        $totalRevenue = $salesRevenue + $otherIncome;
        $totalExpenses = (float) Expense::sum('amount');
        $netProfit = $totalRevenue - $totalExpenses;
        $margin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;

        $thisMonthSales = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $prevMonthSales = (float) Sale::where('status', '!=', 'cancelled')->whereBetween('sale_date', [$prevStart, $prevEnd])->sum('total_amount');
        $growth = $prevMonthSales > 0 ? round((($thisMonthSales - $prevMonthSales) / $prevMonthSales) * 100, 1) : ($thisMonthSales > 0 ? 100.0 : 0.0);

        $totalInvoiced = (float) Invoice::where('status', '!=', 'cancelled')->sum('total_amount');
        $totalPaid = (float) Invoice::where('status', '!=', 'cancelled')->sum('paid_amount');
        $collectionRate = $totalInvoiced > 0 ? round(($totalPaid / $totalInvoiced) * 100, 1) : 100.0;
        $overdueCount = Invoice::where('status', 'overdue')->count();

        $activeProducts = Product::where('status', 'active')->where('type', 'product')->count();
        $lowStockCount = Product::where('status', 'active')->where('type', 'product')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $stockHealth = $activeProducts > 0 ? round((($activeProducts - $lowStockCount) / $activeProducts) * 100, 1) : 100.0;

        // Compute weighted Business Health Score (0-100)
        $score = 50;
        $score += $margin >= 20 ? 20 : ($margin > 0 ? 12 : -10);
        $score += $collectionRate >= 80 ? 15 : ($collectionRate >= 50 ? 8 : 0);
        $score += $stockHealth >= 80 ? 15 : ($stockHealth >= 50 ? 8 : 0);
        $score = max(10, min(100, (int) round($score)));

        $recommendations = [];
        if ($lowStockCount > 0) {
            $recommendations[] = "Restock {$lowStockCount} low-stock SKU(s) immediately to prevent lost sales orders.";
        }
        if ($overdueCount > 0) {
            $recommendations[] = "Follow up on {$overdueCount} overdue invoice(s) using Automated Payment Reminders.";
        }
        if ($margin < 15 && $totalRevenue > 0) {
            $recommendations[] = 'Operating margin is below 15%. Audit high expense categories and low-margin SKUs.';
        }
        if ($recommendations === []) {
            $recommendations[] = 'Operations look strong! Consider launching a VIP retention campaign or coupon to grow repeat orders.';
        }

        return [
            'health_score' => $score,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'margin' => $margin,
            'mom_growth' => $growth,
            'collection_rate' => $collectionRate,
            'stock_health' => $stockHealth,
            'low_stock_count' => $lowStockCount,
            'overdue_count' => $overdueCount,
            'purchase_spend' => (float) Purchase::where('status', '!=', 'cancelled')->sum('total_amount'),
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Build live KPI & insight cards for the 4 Specialized AI Agents (Sales, Finance, CRM, Inventory).
     */
    public function getAgentSnapshots(): array
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $prevMonthStart = $now->copy()->subMonth()->startOfMonth()->toDateString();
        $prevMonthEnd = $now->copy()->subMonth()->endOfMonth()->toDateString();

        $thisMonthSales = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $prevMonthSales = (float) Sale::where('status', '!=', 'cancelled')->whereBetween('sale_date', [$prevMonthStart, $prevMonthEnd])->sum('total_amount');
        $pendingOrders = Sale::where('status', 'pending')->count();
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'cancelled')
            ->when(BusinessContext::activeBusinessId(), fn ($q, $bid) => $q->where('sales.business_id', $bid))
            ->select('sale_items.product_name', DB::raw('SUM(sale_items.quantity) as qty'), DB::raw('SUM(sale_items.total_price) as revenue'))
            ->groupBy('sale_items.product_name')
            ->orderByDesc('revenue')
            ->limit(4)
            ->get();

        $totalInvoiced = (float) Invoice::where('status', '!=', 'cancelled')->sum('total_amount');
        $totalPaid = (float) Invoice::where('status', '!=', 'cancelled')->sum('paid_amount');
        $overdueAmount = (float) Invoice::where('status', 'overdue')->sum(DB::raw('total_amount - paid_amount'));
        $overdueCount = Invoice::where('status', 'overdue')->count();
        $totalExpenses = (float) Expense::sum('amount');
        $otherIncome = (float) Income::where('status', 'received')->sum('amount');
        $totalRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount') + $otherIncome;
        $collectionRate = $totalInvoiced > 0 ? round(($totalPaid / $totalInvoiced) * 100, 1) : 100.0;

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

        // Inventory AI Agent metrics
        $activeSkus = Product::where('status', 'active')->count();
        $lowStockItems = Product::where('status', 'active')
            ->where('type', 'product')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(4)
            ->get();
        $outOfStockCount = Product::where('status', 'active')->where('type', 'product')->where('stock_quantity', '<=', 0)->count();
        $inventoryValue = (float) Product::where('status', 'active')->where('type', 'product')->sum(DB::raw('cost_price * stock_quantity'));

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
            'inventory' => [
                'active_skus' => $activeSkus,
                'low_stock_count' => $lowStockItems->count(),
                'out_of_stock_count' => $outOfStockCount,
                'inventory_value' => $inventoryValue,
                'low_stock_items' => $lowStockItems,
            ],
        ];
    }

    // --- Staging Helpers (Confirmation before Mutating DB) ---

    private function stageCreateCustomer(string $text): array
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

        $clean = preg_replace('/^(create|add|new|naya|jodo)\s+(customer|grahak)\s+/i', '', $text) ?? '';
        $clean = preg_replace('/^(customer|grahak)\s+(jodo|banao|add)\s+/i', '', $clean) ?? $clean;
        $namePart = preg_split('/\b(email|phone|segment|company)\b/i', $clean)[0] ?? '';
        $name = trim($namePart, " \t\n\r\"',:-");

        if ($name === '') {
            return [
                'reply' => "Please specify a customer name. Example:\n`create customer Priya Sharma email priya@acme.com phone 9876543210 segment vip`\nor Hindi: `naya customer Rahul Verma email rahul@demo.in`",
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        if ($email && Customer::where('email', $email)->exists()) {
            return [
                'reply' => "A customer with email **{$email}** already exists in CRM.",
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        $params = compact('name', 'company', 'email', 'phone', 'segment');

        return [
            'reply' => "**Confirmation Required — Create Customer**\n"
                ."- Name: **{$name}**\n"
                ."- Segment: `".strtoupper($segment)."`\n"
                .($email ? "- Email: {$email}\n" : '')
                .($phone ? "- Phone: {$phone}\n" : '')
                ."\nPlease click **Confirm & Execute** below to save this customer.",
            'action_taken' => 'create_customer',
            'action_status' => 'pending_confirmation',
            'payload' => [],
            'pending_action' => [
                'type' => 'create_customer',
                'summary' => "Create customer '{$name}'",
                'params' => $params,
            ],
        ];
    }

    private function stageRecordExpense(string $text, string $sym): array
    {
        if (! preg_match('/[₹$€£]?\s*([0-9]+(?:\.[0-9]{1,2})?)/', $text, $amtMatch)) {
            return [
                'reply' => "Please provide an expense amount. Example:\n`record expense 1200 for Office Internet category utilities`\nor Hindi: `kharcha likho 500 office tea ke liye`",
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        $amount = (float) $amtMatch[1];
        if ($amount <= 0) {
            return [
                'reply' => 'Expense amount must be greater than zero.',
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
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
        } else {
            $stripped = preg_replace('/^(?:(?:record|add|create|log|likho)\s+(?:expense|kharcha)|(?:expense|kharcha)\s+(?:likho|add|jodo))\s+[₹$€£]?\s*[0-9]+(?:\.[0-9]{1,2})?/i', '', $text) ?? '';
            $stripped = preg_replace('/\s+category\s+[a-z_]+$/i', '', $stripped) ?? $stripped;
            $stripped = preg_replace('/\s+ke\s+liye$/i', '', trim($stripped, " \"',:-")) ?: '';
            if (trim($stripped) !== '') {
                $title = trim($stripped, " \"',:-");
            }
        }

        return [
            'reply' => "**Confirmation Required — Record Expense**\n"
                ."- Title: **{$title}**\n"
                ."- Amount: **{$sym}".number_format($amount, 2)."**\n"
                ."- Category: `{$category}`\n\nClick **Confirm & Execute** to log this expense.",
            'action_taken' => 'record_expense',
            'action_status' => 'pending_confirmation',
            'payload' => [],
            'pending_action' => [
                'type' => 'record_expense',
                'summary' => "Record expense {$sym}".number_format($amount, 2)." ({$title})",
                'params' => compact('title', 'amount', 'category'),
            ],
        ];
    }

    private function stageRecordIncome(string $text, string $sym): array
    {
        if (! preg_match('/[₹$€£]?\s*([0-9]+(?:\.[0-9]{1,2})?)/', $text, $amtMatch)) {
            return [
                'reply' => "Please provide an income amount. Example:\n`record income 5000 for Consulting Retainer`",
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        $amount = (float) $amtMatch[1];
        $title = 'AI Logged Income';
        if (preg_match('/\b(?:for|ke liye)\s+(.+)$/i', $text, $tm)) {
            $title = trim($tm[1], " \"'");
        }

        return [
            'reply' => "**Confirmation Required — Record Income**\n"
                ."- Title: **{$title}**\n"
                ."- Amount: **{$sym}".number_format($amount, 2)."**\n\nClick **Confirm & Execute** to save this income entry.",
            'action_taken' => 'record_income',
            'action_status' => 'pending_confirmation',
            'payload' => [],
            'pending_action' => [
                'type' => 'record_income',
                'summary' => "Record income {$sym}".number_format($amount, 2)." ({$title})",
                'params' => ['title' => $title, 'amount' => $amount, 'category' => 'service'],
            ],
        ];
    }

    private function stageRestock(string $text): array
    {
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
                'reply' => 'Specify a valid SKU and positive quantity. Example: `restock BP-1001 by 20`.',
                'action_taken' => null,
                'action_status' => null,
                'payload' => [],
                'pending_action' => null,
            ];
        }

        return [
            'reply' => "**Confirmation Required — Restock Inventory**\n"
                ."- Product: **{$product->name}** (`{$product->sku}`)\n"
                ."- Add Quantity: **+{$qty} {$product->unit}** (Current: {$product->stock_quantity} -> ".($product->stock_quantity + $qty).")\n\nClick **Confirm & Execute** to update stock.",
            'action_taken' => 'restock_product',
            'action_status' => 'pending_confirmation',
            'payload' => [],
            'pending_action' => [
                'type' => 'restock_product',
                'summary' => "Restock {$product->sku} by +{$qty}",
                'params' => ['product_id' => $product->id, 'quantity' => $qty],
            ],
        ];
    }

    private function stageRunAutomations(): array
    {
        return [
            'reply' => "**Confirmation Required — Execute Active Automations**\nThis will run all enabled automation rules (Low Stock alerts, Overdue Invoices, Payment Reminders, VIP Upgrades) right now. Click **Confirm & Execute** to proceed.",
            'action_taken' => 'run_automations',
            'action_status' => 'pending_confirmation',
            'payload' => [],
            'pending_action' => [
                'type' => 'run_automations',
                'summary' => 'Execute all active business automation rules',
                'params' => [],
            ],
        ];
    }

    // --- Commit Helpers (Executed only after confirmation) ---

    private function commitCreateCustomer(array $params): array
    {
        if (! empty($params['email']) && Customer::where('email', $params['email'])->exists()) {
            return ['reply' => "Customer with email **{$params['email']}** already exists.", 'action_taken' => null, 'payload' => []];
        }

        $customer = Customer::create([
            'name' => $params['name'],
            'company' => $params['company'] ?? null,
            'email' => $params['email'] ?? null,
            'phone' => $params['phone'] ?? null,
            'segment' => $params['segment'] ?? 'regular',
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('ai_assistant', 'customer_created', "Confirmed AI action: created customer '{$customer->name}' (#{$customer->id}).");
        NotificationService::notify('ai_action', 'AI Created Customer', "Added {$customer->name} to CRM.", route('customers.show', $customer), auth()->id());

        return [
            'reply' => "Confirmed & Executed! Created customer **{$customer->name}** (Segment: `".strtoupper($customer->segment)."`).",
            'action_taken' => 'customer_created',
            'payload' => [
                'customer_id' => $customer->id,
                'url' => route('customers.show', $customer),
                'label' => 'View Customer Profile',
            ],
        ];
    }

    private function commitRecordExpense(array $params, string $sym): array
    {
        $expense = Expense::create([
            'expense_number' => 'EXP-'.date('Y').'-'.strtoupper(Str::random(5)),
            'category' => $params['category'] ?? 'operations',
            'title' => $params['title'] ?? 'AI Expense',
            'amount' => (float) $params['amount'],
            'expense_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
            'notes' => 'Confirmed via BizPilot AI Assistant',
            'user_id' => auth()->id(),
        ]);

        ActivityLog::record('ai_assistant', 'expense_recorded', "Confirmed AI action: recorded expense {$expense->expense_number}.");

        return [
            'reply' => "Confirmed & Executed! Recorded expense **{$expense->expense_number}**: **{$expense->title}** for **{$sym}".number_format((float) $expense->amount, 2)."**.",
            'action_taken' => 'expense_recorded',
            'payload' => ['expense_id' => $expense->id, 'url' => route('finance.index'), 'label' => 'Open Finance Ledger'],
        ];
    }

    private function commitRecordIncome(array $params, string $sym): array
    {
        $income = Income::create([
            'income_number' => 'INC-'.date('Y').'-'.strtoupper(Str::random(5)),
            'category' => $params['category'] ?? 'service',
            'title' => $params['title'] ?? 'AI Income',
            'source' => 'Client',
            'amount' => (float) $params['amount'],
            'income_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'received',
            'notes' => 'Confirmed via BizPilot AI Assistant',
            'user_id' => auth()->id(),
        ]);

        ActivityLog::record('ai_assistant', 'income_recorded', "Confirmed AI action: recorded income {$income->income_number}.");

        return [
            'reply' => "Confirmed & Executed! Recorded income **{$income->income_number}**: **{$income->title}** for **{$sym}".number_format((float) $income->amount, 2)."**.",
            'action_taken' => 'income_recorded',
            'payload' => ['income_id' => $income->id, 'url' => route('finance.index'), 'label' => 'Open Finance Ledger'],
        ];
    }

    private function commitRestock(array $params): array
    {
        $product = Product::find($params['product_id'] ?? 0);
        $qty = (int) ($params['quantity'] ?? 0);
        if (! $product || $qty <= 0) {
            return ['reply' => 'Product not found or invalid quantity.', 'action_taken' => null, 'payload' => []];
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
            'notes' => 'Confirmed restock via AI Assistant',
        ]);

        ActivityLog::record('ai_assistant', 'stock_updated', "Confirmed AI restock for {$product->sku} (+{$qty}).");

        return [
            'reply' => "Confirmed & Executed! Restocked **{$product->name}** (`{$product->sku}`): **+{$qty}** {$product->unit}. New stock: **{$product->stock_quantity}**.",
            'action_taken' => 'stock_updated',
            'payload' => ['product_id' => $product->id, 'url' => route('products.index'), 'label' => 'View Inventory'],
        ];
    }

    private function commitRunAutomations(): array
    {
        $logs = $this->automationEngine->runAllActive();
        if (count($logs) === 0) {
            return ['reply' => 'No active automation rules enabled right now.', 'action_taken' => null, 'payload' => []];
        }

        $lines = array_map(fn ($l) => "- **{$l->rule?->name}**: {$l->summary}", $logs);

        return [
            'reply' => 'Confirmed & Executed **'.count($logs)."** automation rule(s):\n".implode("\n", $lines),
            'action_taken' => 'automations_executed',
            'payload' => ['url' => route('automations.index'), 'label' => 'View Automation Logs'],
        ];
    }

    private function commitCreateTask(array $params): array
    {
        $task = Task::create([
            'title' => $params['title'] ?? 'Follow up task',
            'priority' => $params['priority'] ?? 'medium',
            'status' => 'pending',
            'due_date' => $params['due_date'] ?? now()->addDays(2)->toDateString(),
            'assigned_to' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        return [
            'reply' => "Created task **{$task->title}** (Due: {$task->due_date?->format('M d, Y')}).",
            'action_taken' => 'task_created',
            'payload' => ['url' => route('tasks.index'), 'label' => 'View Tasks'],
        ];
    }

    // --- Read Query Handlers ---

    private function queryLowStock(string $sym): array
    {
        $items = Product::where('status', 'active')
            ->where('type', 'product')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->limit(10)
            ->get();

        if ($items->isEmpty()) {
            return [
                'reply' => 'Sabhi active products ka stock healthy level par hai (no low-stock alerts).',
                'action_taken' => null,
                'action_status' => null,
                'payload' => ['url' => route('products.index'), 'label' => 'View Inventory'],
                'pending_action' => null,
            ];
        }

        $lines = $items->map(fn (Product $p) => sprintf(
            '- **%s** (`%s`): **%d** %s bache hain (min %d) — Cost %s%s',
            $p->name, $p->sku, $p->stock_quantity, $p->unit, $p->low_stock_threshold, $sym, number_format((float) $p->cost_price, 2)
        ))->implode("\n");

        return [
            'reply' => "**{$items->count()}** low-stock item(s) mile hain:\n{$lines}\n\nTip: `restock {$items->first()->sku} by 25` likh kar restock confirm karein.",
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('products.index', ['filter' => 'low_stock']), 'label' => 'Open Low Stock Filter'],
            'pending_action' => null,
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
            $heading = 'Unpaid / Baki Invoices';
        }

        $invoices = $query->orderBy('due_date')->limit(8)->get();
        if ($invoices->isEmpty()) {
            return [
                'reply' => "Badhai! Abhi koi {$heading} pending nahi hai.",
                'action_taken' => null,
                'action_status' => null,
                'payload' => ['url' => route('invoices.index'), 'label' => 'View Invoices'],
                'pending_action' => null,
            ];
        }

        $totalDue = $invoices->sum(fn (Invoice $i) => $i->balanceDue());
        $lines = $invoices->map(fn (Invoice $i) => sprintf(
            '- **%s** (%s) — Due %s — Baki: **%s%s** [`%s`]',
            $i->invoice_number, $i->customer?->name ?? 'Customer', $i->due_date?->format('M d, Y') ?? '-', $sym, number_format($i->balanceDue(), 2), strtoupper($i->status)
        ))->implode("\n");

        return [
            'reply' => "**{$heading}** ({$invoices->count()} shown, Total Baki: **{$sym}".number_format($totalDue, 2)."**):\n{$lines}",
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('invoices.index'), 'label' => 'Manage Billing'],
            'pending_action' => null,
        ];
    }

    private function handleSalesAgent(string $lower, string $sym): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $todaySales = (float) Sale::where('status', '!=', 'cancelled')->whereDate('sale_date', now()->toDateString())->sum('total_amount');
        $monthSales = (float) Sale::where('status', '!=', 'cancelled')->where('sale_date', '>=', $monthStart)->sum('total_amount');
        $totalOrders = Sale::where('status', '!=', 'cancelled')->count();
        $avgOrder = $totalOrders > 0 ? (float) Sale::where('status', '!=', 'cancelled')->avg('total_amount') : 0;
        $pendingCount = Sale::where('status', 'pending')->count();

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', '!=', 'cancelled')
            ->when(BusinessContext::activeBusinessId(), fn ($q, $bid) => $q->where('sales.business_id', $bid))
            ->select('sale_items.product_name', DB::raw('SUM(sale_items.quantity) as qty'), DB::raw('SUM(sale_items.total_price) as rev'))
            ->groupBy('sale_items.product_name')
            ->orderByDesc('rev')
            ->limit(3)
            ->get();

        $prodLines = $topProducts->map(fn ($p) => "- **{$p->product_name}**: {$p->qty} units ({$sym}".number_format((float) $p->rev, 2).')')->implode("\n");

        return [
            'reply' => "**Sales AI Agent Report**\n"
                ."- Aaj ki Sales (Today): **{$sym}".number_format($todaySales, 2)."**\n"
                ."- Is Mahine ki Sales (This Month): **{$sym}".number_format($monthSales, 2)."**\n"
                ."- Average Order Value: **{$sym}".number_format($avgOrder, 2)."** ({$totalOrders} orders)\n"
                ."- Pending Orders: **{$pendingCount}**\n\n"
                ."**Top Selling Products:**\n".($prodLines ?: '- No sales recorded yet.'),
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('sales.index'), 'label' => 'Open Sales Pipeline'],
            'pending_action' => null,
        ];
    }

    private function handleFinanceAgent(string $lower, string $sym): array
    {
        $salesRev = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $otherIncome = (float) Income::where('status', 'received')->sum('amount');
        $revenue = $salesRev + $otherIncome;
        $collected = (float) Payment::where('status', 'completed')->sum('amount') + $otherIncome;
        $expenses = (float) Expense::sum('amount');
        $netProfit = $revenue - $expenses;
        $margin = $revenue > 0 ? round(($netProfit / $revenue) * 100, 1) : 0;
        $receivables = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_amount - paid_amount'));

        $topExpenseCat = Expense::select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->first();

        return [
            'reply' => "**Finance AI Agent Analysis**\n"
                ."- Total Revenue (Sales + Income): **{$sym}".number_format($revenue, 2)."**\n"
                ."- Cash Collected: **{$sym}".number_format($collected, 2)."**\n"
                ."- Outstanding Receivables (Baki): **{$sym}".number_format($receivables, 2)."**\n"
                ."- Total Expenses (Kharcha): **{$sym}".number_format($expenses, 2)."**\n"
                ."- Net Profit (Munafa): **{$sym}".number_format($netProfit, 2)."** (Margin: **{$margin}%**)\n"
                .($topExpenseCat ? '- Largest Expense Category: `'.strtoupper($topExpenseCat->category)."` ({$sym}".number_format((float) $topExpenseCat->total, 2).')' : ''),
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('finance.index'), 'label' => 'Open Finance & Payments'],
            'pending_action' => null,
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
            '- **%s** (`%s`) — Total Spend: **%s%s**',
            $c->name, strtoupper($c->segment), $sym, number_format((float) ($c->spent ?? 0), 2)
        ))->implode("\n");

        return [
            'reply' => "**CRM AI Agent Intelligence**\n"
                ."- Total Customers: **{$total}** ({$vip} VIP accounts)\n"
                ."- Dormant Accounts (45+ days inactive): **{$dormantCount}**\n\n"
                ."**Top Customers:**\n".($topLines ?: '- No customer records yet.'),
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('customers.index'), 'label' => 'Open CRM Directory'],
            'pending_action' => null,
        ];
    }

    private function handleInventoryAgent(string $lower, string $sym): array
    {
        $total = Product::where('status', 'active')->count();
        $low = Product::where('status', 'active')->where('type', 'product')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->get();
        $out = Product::where('status', 'active')->where('type', 'product')->where('stock_quantity', '<=', 0)->count();
        $val = (float) Product::where('status', 'active')->where('type', 'product')->sum(DB::raw('cost_price * stock_quantity'));

        $lowLines = $low->take(5)->map(fn ($p) => "- **{$p->name}** (`{$p->sku}`): {$p->stock_quantity} left (min {$p->low_stock_threshold})")->implode("\n");

        return [
            'reply' => "**Inventory AI Agent Report**\n"
                ."- Active Products & Services: **{$total}**\n"
                ."- Inventory Cost Valuation: **{$sym}".number_format($val, 2)."**\n"
                ."- Low Stock Alerts: **{$low->count()}** (Out of Stock: **{$out}**)\n\n"
                .($lowLines ? "**Reorder Recommendations:**\n{$lowLines}" : 'All product stock levels are healthy!'),
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('products.index'), 'label' => 'Manage Inventory'],
            'pending_action' => null,
        ];
    }

    private function globalSearchReply(string $term, string $sym): array
    {
        $customers = Customer::where('name', 'like', "%{$term}%")->orWhere('company', 'like', "%{$term}%")->limit(4)->get();
        $products = Product::where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")->limit(4)->get();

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
            'action_status' => null,
            'payload' => [],
            'pending_action' => null,
        ];
    }

    private function executiveSummary(string $sym): array
    {
        $customers = Customer::count();
        $lowStock = Product::where('status', 'active')->where('type', 'product')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $overdue = Invoice::where('status', 'overdue')->count();
        $revenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount') + (float) Income::where('status', 'received')->sum('amount');

        return [
            'reply' => "**BizPilot Live Snapshot (".(BusinessProfile::current()->business_name ?? 'Workspace').")**\n"
                ."- Total Revenue: **{$sym}".number_format($revenue, 2)."**\n"
                ."- Customers: **{$customers}** | Low Stock: **{$lowStock}** | Overdue Bills: **{$overdue}**\n\n"
                ."Aap English ya Hindi mein puch sakte hain: `kam stock batao`, `baki invoice dikhao`, `aaj ki sale`, `naya customer Rahul email r@x.com`, `kharcha likho 500 tea`, ya `help`.",
            'action_taken' => null,
            'action_status' => null,
            'payload' => ['url' => route('dashboard'), 'label' => 'Go to Dashboard'],
            'pending_action' => null,
        ];
    }

    private function isHelpQuery(string $lower): bool
    {
        return in_array($lower, ['help', 'commands', 'what can you do', '?', 'madad'], true)
            || str_contains($lower, 'help')
            || str_contains($lower, 'madad');
    }

    private function helpResponse(string $agentType, string $sym): array
    {
        return [
            'reply' => "**BizPilot AI Command Guide (English + Hindi/Hinglish)** (Agent: `".strtoupper($agentType)."`)\n"
                ."Read Queries:\n"
                ."- `show low stock` / `kam stock batao`\n"
                ."- `show overdue invoices` / `baki bill dikhao`\n"
                ."- `revenue and profit` / `munafa aur bikri batao`\n"
                ."- `top customers` / `inventory analysis`\n\n"
                ."Actions (Confirm before save):\n"
                ."- `create customer Priya email priya@acme.in phone 9876543210 segment vip`\n"
                ."- `record expense 500 for Office Tea category utilities` / `kharcha likho 500 tea ke liye`\n"
                ."- `record income 4500 for Consulting`\n"
                ."- `restock BP-1002 by 25`\n"
                ."- `run automation rules` / `automation chalao`",
            'action_taken' => null,
            'action_status' => null,
            'payload' => [],
            'pending_action' => null,
        ];
    }

    private function tryExternalAi(string $prompt, string $agentType, string $sym): ?string
    {
        $provider = strtolower((string) config('services.ai.provider', 'local'));
        $apiKey = (string) config('services.ai.api_key', '');
        if ($provider === 'local' || $apiKey === '') {
            return null;
        }

        $analysis = $this->generateBusinessAnalysis();
        $systemPrompt = "You are BizPilot AI ({$agentType} agent) for ".(BusinessProfile::current()->business_name ?? 'BizPilot')
            .". Currency: {$sym}. Live metrics: Revenue {$sym}{$analysis['total_revenue']}, Expenses {$sym}{$analysis['total_expenses']}, "
            ."Net Profit {$sym}{$analysis['net_profit']}, Low Stock SKUs: {$analysis['low_stock_count']}, Overdue Invoices: {$analysis['overdue_count']}. "
            .'Reply concisely in the same language (English or Hinglish/Hindi) the user asked.';

        try {
            if ($provider === 'openai') {
                $baseUrl = rtrim((string) config('services.ai.base_url', 'https://api.openai.com/v1'), '/');
                $res = Http::withToken($apiKey)->timeout(10)->post($baseUrl.'/chat/completions', [
                    'model' => config('services.ai.model', 'gpt-4o-mini'),
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                if ($res->successful()) {
                    return $res->json('choices.0.message.content');
                }
            } elseif ($provider === 'gemini') {
                $model = config('services.ai.model', 'gemini-2.0-flash');
                $res = Http::timeout(10)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $systemPrompt."\n\nUser: ".$prompt]]]],
                ]);
                if ($res->successful()) {
                    return $res->json('candidates.0.content.parts.0.text');
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
