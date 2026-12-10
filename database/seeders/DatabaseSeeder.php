<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AppNotification;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\PermissionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'admin@gmail.com')->exists()) {
            return;
        }

        PermissionService::seedDefaults();

        $admin = User::create([
            'name' => 'Alex Morgan',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('admin'),
            'role' => 'admin',
            'is_super_admin' => true,
            'status' => 'active',
            'phone' => '+1-555-0100',
            'job_title' => 'Chief Operations Officer',
            'avatar_color' => '#4F46E5',
            'last_login_at' => now(),
        ]);

        $manager = User::create([
            'name' => 'Priya Nair',
            'email' => 'manager@bizpilot.io',
            'password' => Hash::make('Password@123'),
            'role' => 'manager',
            'status' => 'active',
            'phone' => '+1-555-0101',
            'job_title' => 'Finance & Sales Manager',
            'avatar_color' => '#0D9488',
        ]);

        $staff = User::create([
            'name' => 'Liam Brooks',
            'email' => 'staff@bizpilot.io',
            'password' => Hash::make('Password@123'),
            'role' => 'staff',
            'status' => 'active',
            'phone' => '+1-555-0102',
            'job_title' => 'Operations Associate',
            'avatar_color' => '#0284C7',
        ]);

        $biz = BusinessProfile::create([
            'user_id' => $admin->id,
            'business_name' => 'BizPilot Technologies Inc.',
            'tagline' => 'AI-Powered Business Operations & Automation',
            'industry' => 'B2B Commerce & Software Solutions',
            'email' => 'billing@bizpilot.io',
            'phone' => '+91 22 4000 0199',
            'website' => 'https://bizpilot.io',
            'address' => '450 Cyber Park, Bandra Kurla Complex',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'state_code' => '27',
            'country' => 'India',
            'tax_id' => '27AABCU9603R1ZM',
            'upi_id' => 'bizpilot@okicici',
            'upi_name' => 'BizPilot Technologies Inc.',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18.00,
            'invoice_prefix' => 'INV-',
            'fiscal_year_start' => 'April',
            'status' => 'active',
            'invoice_footer_notes' => 'Payment due within 14 days via UPI, NEFT/RTGS, or Corporate Card. Thank you for partnering with BizPilot!',
        ]);

        $biz->members()->syncWithoutDetaching([
            $admin->id => ['role' => 'admin'],
            $manager->id => ['role' => 'manager'],
            $staff->id => ['role' => 'staff'],
        ]);
        $admin->update(['current_business_id' => $biz->id]);
        $manager->update(['current_business_id' => $biz->id]);
        $staff->update(['current_business_id' => $biz->id]);
        BusinessContext::setActiveBusinessId($biz->id);

        $customersData = [
            ['name' => 'Sophia Laurent', 'company' => 'Aether Dynamics', 'email' => 'sophia@aetherdynamics.com', 'phone' => '+1-555-0201', 'city' => 'San Francisco', 'country' => 'USA', 'segment' => 'vip', 'credit_limit' => 50000],
            ['name' => 'Daniel Okafor', 'company' => 'NovaGrid Logistics', 'email' => 'daniel@novagrid.io', 'phone' => '+1-555-0202', 'city' => 'Chicago', 'country' => 'USA', 'segment' => 'enterprise', 'credit_limit' => 35000],
            ['name' => 'Meera Patel', 'company' => 'Zenith Retail Co.', 'email' => 'meera@zenithretail.com', 'phone' => '+1-555-0203', 'city' => 'New York', 'country' => 'USA', 'segment' => 'vip', 'credit_limit' => 40000],
            ['name' => 'Lucas Meyer', 'company' => 'Nordic Supply GmbH', 'email' => 'lucas@nordicsupply.de', 'phone' => '+49-30-5550204', 'city' => 'Berlin', 'country' => 'Germany', 'segment' => 'enterprise', 'credit_limit' => 30000],
            ['name' => 'Hannah Kim', 'company' => 'PixelCraft Studio', 'email' => 'hannah@pixelcraft.co', 'phone' => '+1-555-0205', 'city' => 'Seattle', 'country' => 'USA', 'segment' => 'regular', 'credit_limit' => 10000],
            ['name' => 'Carlos Rivera', 'company' => 'Solis Hospitality', 'email' => 'carlos@solishotels.com', 'phone' => '+1-555-0206', 'city' => 'Miami', 'country' => 'USA', 'segment' => 'regular', 'credit_limit' => 12000],
            ['name' => 'Amelia Wright', 'company' => 'Vertex Health Systems', 'email' => 'amelia@vertexhealth.org', 'phone' => '+1-555-0207', 'city' => 'Boston', 'country' => 'USA', 'segment' => 'lead', 'credit_limit' => 5000],
            ['name' => 'Rohan Deshmukh', 'company' => 'Kinetix Manufacturing', 'email' => 'rohan@kinetixmfg.in', 'phone' => '+91-22-5550208', 'city' => 'Pune', 'state' => 'Maharashtra', 'state_code' => '27', 'gstin' => '27AAACK1234F1Z2', 'country' => 'India', 'segment' => 'regular', 'credit_limit' => 20000],
        ];

        $customers = [];
        foreach ($customersData as $c) {
            $customers[] = Customer::create([...$c, 'status' => 'active', 'created_by' => $admin->id]);
        }

        $productsData = [
            ['sku' => 'BP-1001', 'hsn_sac' => '84705010', 'gst_rate' => 18, 'name' => 'Enterprise POS Terminal Pro', 'category' => 'Hardware', 'unit' => 'pcs', 'cost_price' => 240, 'selling_price' => 450, 'stock_quantity' => 42, 'low_stock_threshold' => 10],
            ['sku' => 'BP-1002', 'hsn_sac' => '84716090', 'gst_rate' => 18, 'name' => 'Smart Barcode Scanner X2', 'category' => 'Hardware', 'unit' => 'pcs', 'cost_price' => 55, 'selling_price' => 125, 'stock_quantity' => 6, 'low_stock_threshold' => 12],
            ['sku' => 'BP-1003', 'hsn_sac' => '998314', 'gst_rate' => 18, 'name' => 'Cloud ERP Core License (Annual)', 'category' => 'Software', 'unit' => 'license', 'cost_price' => 120, 'selling_price' => 599, 'stock_quantity' => 140, 'low_stock_threshold' => 20],
            ['sku' => 'BP-1004', 'hsn_sac' => '998314', 'gst_rate' => 18, 'name' => 'AI Analytics Add-on Suite', 'category' => 'Software', 'unit' => 'license', 'cost_price' => 80, 'selling_price' => 349, 'stock_quantity' => 85, 'low_stock_threshold' => 15],
            ['sku' => 'BP-1005', 'hsn_sac' => '84433210', 'gst_rate' => 18, 'name' => 'Thermal Receipt Printer T80', 'category' => 'Hardware', 'unit' => 'pcs', 'cost_price' => 95, 'selling_price' => 210, 'stock_quantity' => 4, 'low_stock_threshold' => 10],
            ['sku' => 'BP-1006', 'hsn_sac' => '85176290', 'gst_rate' => 18, 'name' => 'IoT Warehouse RFID Gateway', 'category' => 'Hardware', 'unit' => 'pcs', 'cost_price' => 310, 'selling_price' => 680, 'stock_quantity' => 19, 'low_stock_threshold' => 8],
            ['sku' => 'BP-1007', 'hsn_sac' => '48119099', 'gst_rate' => 12, 'name' => 'Thermal Paper Roll Pack (50x)', 'category' => 'Consumables', 'unit' => 'box', 'cost_price' => 18, 'selling_price' => 45, 'stock_quantity' => 8, 'low_stock_threshold' => 15],
            ['sku' => 'BP-1008', 'hsn_sac' => '998313', 'gst_rate' => 18, 'name' => 'Dedicated Onboarding & Training', 'category' => 'Services', 'unit' => 'hr', 'cost_price' => 40, 'selling_price' => 150, 'stock_quantity' => 200, 'low_stock_threshold' => 25],
        ];

        $products = [];
        foreach ($productsData as $p) {
            $prod = Product::create([...$p, 'status' => 'active', 'description' => $p['name'].' — commercial grade solution.']);
            $products[] = $prod;
            StockMovement::create([
                'product_id' => $prod->id,
                'user_id' => $admin->id,
                'type' => 'in',
                'quantity' => $prod->stock_quantity,
                'previous_stock' => 0,
                'new_stock' => $prod->stock_quantity,
                'reference' => 'OPENING-SEED',
                'notes' => 'Initial warehouse stock',
            ]);
        }

        $now = Carbon::now();
        $salesSpec = [
            ['customer' => 0, 'daysAgo' => 135, 'items' => [[0, 6], [2, 5]], 'paidRatio' => 1.0, 'status' => 'completed'],
            ['customer' => 1, 'daysAgo' => 102, 'items' => [[5, 4], [3, 6]], 'paidRatio' => 1.0, 'status' => 'completed'],
            ['customer' => 2, 'daysAgo' => 75,  'items' => [[0, 8], [7, 10]], 'paidRatio' => 1.0, 'status' => 'completed'],
            ['customer' => 3, 'daysAgo' => 48,  'items' => [[2, 8], [3, 5]], 'paidRatio' => 1.0, 'status' => 'completed'],
            ['customer' => 4, 'daysAgo' => 28,  'items' => [[1, 4], [6, 10]], 'paidRatio' => 0.5, 'status' => 'completed'],
            ['customer' => 1, 'daysAgo' => 22,  'items' => [[5, 3], [0, 3]], 'paidRatio' => 0.0, 'status' => 'confirmed', 'overdue' => true],
            ['customer' => 0, 'daysAgo' => 7,   'items' => [[2, 6], [3, 6]], 'paidRatio' => 1.0, 'status' => 'completed'],
            ['customer' => 5, 'daysAgo' => 2,   'items' => [[4, 3], [6, 6]], 'paidRatio' => 0.0, 'status' => 'pending'],
        ];

        foreach ($salesSpec as $idx => $spec) {
            $saleDate = $now->copy()->subDays($spec['daysAgo']);
            $subtotal = 0;
            $lineItems = [];
            foreach ($spec['items'] as [$pIdx, $qty]) {
                $prod = $products[$pIdx];
                $lineTotal = round($qty * (float) $prod->selling_price, 2);
                $subtotal += $lineTotal;
                $lineItems[] = ['product' => $prod, 'qty' => $qty, 'price' => (float) $prod->selling_price, 'total' => $lineTotal];
            }

            $tax = round($subtotal * 0.10, 2);
            $total = round($subtotal + $tax, 2);

            $sale = Sale::create([
                'sale_number' => 'SAL-'.$saleDate->format('Y').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'customer_id' => $customers[$spec['customer']]->id,
                'user_id' => $idx % 2 === 0 ? $admin->id : $manager->id,
                'sale_date' => $saleDate->toDateString(),
                'status' => $spec['status'],
                'subtotal' => $subtotal,
                'tax_rate' => 10.00,
                'tax_amount' => $tax,
                'discount_amount' => 0,
                'total_amount' => $total,
                'notes' => 'Commercial order processed via BizPilot.',
            ]);

            foreach ($lineItems as $li) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $li['product']->id,
                    'product_name' => $li['product']->name,
                    'quantity' => $li['qty'],
                    'unit_price' => $li['price'],
                    'total_price' => $li['total'],
                ]);
            }

            $isOverdue = $spec['overdue'] ?? false;
            $dueDate = $isOverdue ? $now->copy()->subDays(5) : $saleDate->copy()->addDays(14);
            $paid = round($total * $spec['paidRatio'], 2);
            $invStatus = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : ($isOverdue ? 'overdue' : 'unpaid'));

            $invoice = Invoice::create([
                'invoice_number' => 'INV-'.$saleDate->format('Y').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'user_id' => $sale->user_id,
                'issue_date' => $saleDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'status' => $invStatus,
                'subtotal' => $subtotal,
                'tax_rate' => 10.00,
                'tax_amount' => $tax,
                'discount_amount' => 0,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'notes' => 'Net 14 payment terms.',
            ]);

            foreach ($lineItems as $li) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $li['product']->id,
                    'description' => $li['product']->name,
                    'quantity' => $li['qty'],
                    'unit_price' => $li['price'],
                    'total_price' => $li['total'],
                ]);
            }

            if ($paid > 0) {
                Payment::create([
                    'payment_number' => 'PAY-'.$saleDate->format('Y').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                    'invoice_id' => $invoice->id,
                    'customer_id' => $sale->customer_id,
                    'user_id' => $manager->id,
                    'amount' => $paid,
                    'payment_method' => $idx % 2 === 0 ? 'bank_transfer' : 'card',
                    'payment_date' => $saleDate->copy()->addDays(2)->toDateString(),
                    'reference' => 'TXN-'.strtoupper(substr(md5((string) $idx), 0, 8)),
                    'status' => 'completed',
                ]);
            }
        }

        $expenses = [
            ['title' => 'Cloud Infrastructure & Clusters', 'category' => 'software', 'vendor' => 'AWS Cloud', 'amount' => 1450, 'daysAgo' => 125],
            ['title' => 'Austin HQ Office Lease', 'category' => 'rent', 'vendor' => 'Parkway Properties', 'amount' => 3200, 'daysAgo' => 95],
            ['title' => 'Q3 Digital Growth Campaign', 'category' => 'marketing', 'vendor' => 'Meta & Google Ads', 'amount' => 1850, 'daysAgo' => 65],
            ['title' => 'Hardware Inventory Replenishment', 'category' => 'inventory', 'vendor' => 'Shenzhen OEM Supply', 'amount' => 2900, 'daysAgo' => 40],
            ['title' => 'Operations Team Payroll Batch', 'category' => 'payroll', 'vendor' => 'Gusto Payroll', 'amount' => 4800, 'daysAgo' => 18],
            ['title' => 'Fiber Internet & Utilities', 'category' => 'utilities', 'vendor' => 'Austin Energy', 'amount' => 420, 'daysAgo' => 6],
        ];

        foreach ($expenses as $i => $exp) {
            $d = $now->copy()->subDays($exp['daysAgo']);
            Expense::create([
                'expense_number' => 'EXP-'.$d->format('Y').'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'category' => $exp['category'],
                'title' => $exp['title'],
                'vendor' => $exp['vendor'],
                'amount' => $exp['amount'],
                'expense_date' => $d->toDateString(),
                'payment_method' => 'bank_transfer',
                'status' => 'paid',
                'user_id' => $admin->id,
            ]);
        }

        AutomationRule::create([
            'name' => 'Low Stock Inventory Watchdog',
            'trigger_type' => 'low_stock',
            'action_type' => 'create_alert',
            'description' => 'Scans active SKUs and alerts operations when stock hits or falls below threshold.',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        AutomationRule::create([
            'name' => 'Overdue Invoice Escalator',
            'trigger_type' => 'overdue_invoice',
            'action_type' => 'update_status',
            'description' => 'Automatically marks past-due unpaid/partial invoices as Overdue for finance follow-up.',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        AutomationRule::create([
            'name' => 'Auto-VIP Loyalty Upgrade',
            'trigger_type' => 'vip_upgrade',
            'action_type' => 'upgrade_segment',
            'description' => 'Upgrades customers whose cumulative spend reaches ₹5,000+ to VIP tier.',
            'condition_config' => ['min_spent' => 5000],
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        AutomationRule::create([
            'name' => 'Dormant Account Detector (60d)',
            'trigger_type' => 'inactive_customer',
            'action_type' => 'create_alert',
            'description' => 'Identifies active CRM accounts with zero orders in the last 60 days.',
            'condition_config' => ['inactive_days' => 60],
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        AutomationRule::create([
            'name' => 'Automated Payment Reminders',
            'trigger_type' => 'payment_reminder',
            'action_type' => 'create_alert',
            'description' => 'Notifies finance and queues reminders for invoices due within 3 days or overdue.',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $supplier = Supplier::create([
            'name' => 'Vikram Mehta',
            'company' => 'Bharat Electronics Wholesale',
            'email' => 'supply@bharatelec.in',
            'phone' => '+91-22-44556677',
            'address' => 'Lamington Road, Mumbai',
            'gst_number' => '27AABCB1234F1Z2',
            'status' => 'active',
        ]);

        $purchase = Purchase::create([
            'purchase_number' => 'PUR-'.$now->format('Y').'-0001',
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'purchase_date' => $now->copy()->subDays(12)->toDateString(),
            'status' => 'received',
            'subtotal' => 2400,
            'tax_rate' => 18,
            'tax_amount' => 432,
            'discount_amount' => 0,
            'total_amount' => 2832,
            'paid_amount' => 2832,
            'payment_status' => 'paid',
            'notes' => 'Hardware batch restock',
        ]);

        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $products[0]->id,
            'product_name' => $products[0]->name,
            'quantity' => 10,
            'unit_cost' => 240,
            'total_cost' => 2400,
        ]);

        Income::create([
            'income_number' => 'INC-'.$now->format('Y').'-0001',
            'category' => 'consulting',
            'title' => 'Enterprise ERP Architecture Retainer',
            'source' => 'Aether Dynamics',
            'amount' => 3500,
            'income_date' => $now->copy()->subDays(5)->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'received',
            'user_id' => $admin->id,
        ]);

        AppNotification::create([
            'type' => 'low_stock',
            'title' => 'Low Stock Alert',
            'message' => '3 hardware/consumable SKUs are below reorder threshold.',
            'action_url' => route('products.index', ['filter' => 'low_stock']),
            'is_read' => false,
        ]);

        $conv = AiConversation::create([
            'user_id' => $admin->id,
            'agent_type' => 'assistant',
            'title' => 'Operations Command Center',
        ]);

        AiMessage::create([
            'conversation_id' => $conv->id,
            'sender' => 'assistant',
            'agent_type' => 'assistant',
            'message' => "Welcome to **BizPilot AI Assistant**! I am connected directly to your live MySQL operations database.\nTry commands like `show low stock`, `overdue invoices`, `revenue summary`, `create customer ...`, `record expense ...`, or `run automation rules`.",
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'module' => 'system',
            'action' => 'seeded',
            'description' => 'BizPilot demo workspace initialized with sample operations data.',
        ]);

        if (\App\Models\HelpContent::count() === 0) {
            \App\Models\HelpContent::create([
                'type' => 'changelog',
                'version' => 'v2.0.0',
                'title' => 'BizPilot 2.0 Complete Platform Transformation',
                'summary' => 'Emerald & White SaaS UI, GST + UPI QR Billing, Support Threads, Inquiries, Feedback, Privacy Center & Admin Controls.',
                'body' => "• Full Indian GST (CGST+SGST / IGST), HSN/SAC codes & GSTR-1 CSV/XLSX register\n• Instant UPI QR & Shareable Customer Payment Links (/pay/{token})\n• Multi-turn Support Tickets with attachments & staff internal notes\n• Inquiry Management, Feedback & Service Reviews, Activity Center & Privacy Deletion Workflow",
                'is_published' => true,
                'created_by' => $admin->id,
                'published_at' => now(),
            ]);
            \App\Models\HelpContent::create([
                'type' => 'faq',
                'category' => 'Billing & GST',
                'title' => 'How are CGST, SGST, and IGST calculated automatically?',
                'summary' => 'Tax type automatically splits based on Business State vs Customer Place of Supply.',
                'body' => 'When Business State Code matches the Customer State or Place of Supply, GST splits evenly into CGST + SGST. When they differ, full IGST is calculated automatically on invoices, PDFs, and GSTR-1 exports.',
                'is_published' => true,
                'sort_order' => 1,
                'created_by' => $admin->id,
                'published_at' => now(),
            ]);
            \App\Models\HelpContent::create([
                'type' => 'guide',
                'category' => 'Getting Started',
                'title' => 'Using UPI QR Payment Links & Submitting UTR',
                'summary' => 'Pay any invoice in seconds via GPay, PhonePe, or Paytm.',
                'body' => 'Open Orders & Invoices in your Customer Panel, click Pay / UPI QR, scan the QR code or tap Open UPI App, and submit your UTR number to settle your invoice.',
                'is_published' => true,
                'sort_order' => 2,
                'created_by' => $admin->id,
                'published_at' => now(),
            ]);
        }
    }
}
