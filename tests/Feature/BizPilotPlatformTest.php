<?php

namespace Tests\Feature;

use App\Mail\CustomerUpdateMail;
use App\Models\Announcement;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\HelpContent;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BizPilotPlatformTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin', string $status = 'active'): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'_'.uniqid().'@bizpilot.io',
            'password' => Hash::make('Password@123'),
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function test_user_registration_login_and_rbac_enforcement(): void
    {
        // First user registers and gets admin role + business profile
        $res = $this->post('/register', [
            'name' => 'Owner One',
            'business_name' => 'Alpha Ops',
            'email' => 'owner@alpha.io',
            'password' => 'SecretPass@123',
            'password_confirmation' => 'SecretPass@123',
        ]);
        $res->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'owner@alpha.io', 'role' => 'admin']);
        $this->assertDatabaseHas('business_profiles', ['business_name' => 'Alpha Ops']);

        $this->post('/logout')->assertRedirect('/login');

        // Staff user cannot access admin panel or business profile settings
        $staff = $this->createUser('staff');
        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->actingAs($staff)->get('/admin')->assertStatus(403);
        $this->actingAs($staff)->get('/business-profile')->assertStatus(403);

        // Inactive user is blocked on login
        $inactive = $this->createUser('staff', 'inactive');
        $this->post('/logout');
        $this->post('/login', ['email' => $inactive->email, 'password' => 'Password@123'])
            ->assertSessionHasErrors('email');
    }

    public function test_business_profile_and_customer_crud_with_search_and_sort(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        BusinessProfile::create([
            'user_id' => $admin->id,
            'business_name' => 'Test Corp',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'INV-',
        ]);

        $this->put('/business-profile', [
            'business_name' => 'BizPilot Prime',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'BP-',
            'fiscal_year_start' => 'April',
        ])->assertRedirect('/business-profile');

        $this->assertDatabaseHas('business_profiles', ['business_name' => 'BizPilot Prime']);

        $this->post('/customers', [
            'name' => 'Zara Sterling',
            'company' => 'Sterling Group',
            'email' => 'zara@sterling.io',
            'segment' => 'vip',
            'status' => 'active',
            'credit_limit' => 25000,
        ])->assertRedirect();

        $customer = Customer::where('email', 'zara@sterling.io')->firstOrFail();
        $this->get('/customers?q=Sterling&segment=vip&sort=name&dir=asc')
            ->assertOk()
            ->assertSee('Zara Sterling');

        $this->put("/customers/{$customer->id}", [
            'name' => 'Zara Sterling-Updated',
            'company' => 'Sterling Group',
            'email' => 'zara@sterling.io',
            'segment' => 'enterprise',
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'segment' => 'enterprise']);
    }

    public function test_sales_inventory_deduction_invoice_pdf_and_payment_flow(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        $customer = Customer::create(['name' => 'Acme Client', 'segment' => 'regular', 'status' => 'active']);
        $product = Product::create([
            'sku' => 'SKU-500',
            'name' => 'Smart Terminal',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 100,
            'selling_price' => 200,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);

        // Create sale with auto-invoice
        $this->post('/sales', [
            'customer_id' => $customer->id,
            'sale_date' => now()->toDateString(),
            'status' => 'confirmed',
            'tax_rate' => 10,
            'discount_amount' => 0,
            'generate_invoice' => 1,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 200],
            ],
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(15, $product->stock_quantity);

        $sale = Sale::firstOrFail();
        $this->assertEquals(1100.00, (float) $sale->total_amount);

        $invoice = Invoice::where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame('unpaid', $invoice->status);

        // Download real PDF invoice
        $pdfRes = $this->get("/invoices/{$invoice->id}/pdf");
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // Record full payment via Finance module
        $this->post('/finance/payments', [
            'invoice_id' => $invoice->id,
            'amount' => 1100.00,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(0.0, $invoice->balanceDue());

        // Cancel sale restores stock
        $this->patch("/sales/{$sale->id}/status", ['status' => 'cancelled'])->assertRedirect();
        $product->refresh();
        $this->assertSame(20, $product->stock_quantity);
    }

    public function test_ai_assistant_nl_commands_confirmation_hindi_and_specialized_agents(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // NL Command: Create Customer -> Must stage pending_confirmation before writing to DB
        $res = $this->postJson('/ai-assistant/send', [
            'agent_type' => 'assistant',
            'message' => 'create customer Nova Robotics email ops@novarobotics.io phone 555-0199 segment enterprise',
        ]);
        $res->assertOk();
        $msgId = $res->json('assistant_message.id');
        $this->assertSame('pending_confirmation', $res->json('assistant_message.action_status'));
        $this->assertDatabaseMissing('customers', ['email' => 'ops@novarobotics.io']);

        // Confirm & Execute creates customer
        $this->postJson("/ai-assistant/confirm/{$msgId}")->assertOk();
        $this->assertDatabaseHas('customers', ['name' => 'Nova Robotics', 'email' => 'ops@novarobotics.io', 'segment' => 'enterprise']);

        // Hindi NL Command: Record Expense -> Confirmation -> Commit
        $res2 = $this->postJson('/ai-assistant/send', [
            'agent_type' => 'finance',
            'message' => 'kharcha likho 320 Cloud Backup ke liye',
        ]);
        $res2->assertOk();
        $msg2Id = $res2->json('assistant_message.id');
        $this->postJson("/ai-assistant/confirm/{$msg2Id}")->assertOk();
        $this->assertDatabaseHas('expenses', ['title' => 'Cloud Backup']);

        // Hindi read query works immediately without confirmation
        $res3 = $this->postJson('/ai-assistant/send', [
            'agent_type' => 'assistant',
            'message' => 'kam stock batao',
        ]);
        $res3->assertOk();

        // Specialized AI Agents hub (Sales, Finance, CRM, Inventory)
        $this->get('/ai-agents')
            ->assertOk()
            ->assertSee('Sales AI Agent')
            ->assertSee('Finance AI Agent')
            ->assertSee('CRM AI Agent')
            ->assertSee('Inventory AI Agent');
    }

    public function test_excel_csv_import_export_automations_reports_and_admin(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // Create overdue invoice + low stock item for automations
        $cust = Customer::create(['name' => 'Late Payer', 'segment' => 'regular', 'status' => 'active']);
        $inv = Invoice::create([
            'invoice_number' => 'INV-TEST-01',
            'customer_id' => $cust->id,
            'user_id' => $admin->id,
            'issue_date' => now()->subDays(20)->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
            'status' => 'unpaid',
            'subtotal' => 500,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 500,
            'paid_amount' => 0,
        ]);

        $rule = AutomationRule::create([
            'name' => 'Overdue Watch',
            'trigger_type' => 'overdue_invoice',
            'action_type' => 'update_status',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->post('/automations/run-all')->assertRedirect();
        $inv->refresh();
        $this->assertSame('overdue', $inv->status);
        $this->assertDatabaseHas('automation_logs', ['rule_id' => $rule->id, 'affected_count' => 1]);

        // Genuine XLSX build + parse roundtrip
        $sheets = new SpreadsheetService();
        $xlsxBinary = $sheets->buildXlsxBinary(
            ['sku', 'name', 'category', 'unit', 'cost_price', 'selling_price', 'stock_quantity', 'low_stock_threshold', 'status'],
            [['BP-XLSX-1', 'Excel Imported Hub', 'Hardware', 'pcs', '50', '120', '30', '5', 'active']],
            'Products'
        );
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_xlsx_').'.xlsx';
        file_put_contents($tmpFile, $xlsxBinary);

        $upload = new UploadedFile($tmpFile, 'products.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post('/data-transfer/import', ['entity' => 'products', 'file' => $upload])->assertRedirect();
        @unlink($tmpFile);

        $this->assertDatabaseHas('products', ['sku' => 'BP-XLSX-1', 'name' => 'Excel Imported Hub']);

        // Global search, Reports, Admin
        $this->getJson('/search?q=Excel')->assertOk()->assertJsonFragment(['title' => 'Excel Imported Hub']);
        $this->get('/reports')->assertOk();
        $this->get('/admin')->assertOk();

        // Admin creates new manager user
        $this->post('/admin/users', [
            'name' => 'Manager Two',
            'email' => 'mgr2@bizpilot.io',
            'role' => 'manager',
            'status' => 'active',
            'password' => 'Password@123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'mgr2@bizpilot.io', 'role' => 'manager']);
    }

    public function test_all_module_pages_and_exports_render_cleanly(): void
    {
        $admin = $this->createUser('admin');
        $customer = Customer::create(['name' => 'Render Client', 'segment' => 'regular', 'status' => 'active']);
        $product = Product::create([
            'sku' => 'SKU-RENDER',
            'name' => 'Render Product',
            'category' => 'General',
            'unit' => 'pcs',
            'cost_price' => 10,
            'selling_price' => 25,
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
            'status' => 'active',
        ]);

        $this->get('/register')->assertOk();

        $admin->update(['is_super_admin' => true]);
        $this->actingAs($admin);

        foreach ([
            '/dashboard',
            '/business-profile',
            '/businesses',
            '/customers',
            '/customers/create',
            "/customers/{$customer->id}",
            "/customers/{$customer->id}/edit",
            '/products',
            '/products/create',
            "/products/{$product->id}/edit",
            '/sales',
            '/sales/create',
            '/purchases',
            '/purchases/create',
            '/invoices',
            '/invoices/create',
            '/finance',
            '/ai-assistant',
            '/ai-agents',
            '/ai-data-entry',
            '/notifications',
            '/reports',
            '/data-transfer',
            '/automations',
            '/admin',
            '/super-admin',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }

        // Verify CSV & XLSX exports return 200
        $this->get('/data-transfer/export/customers?format=csv')->assertOk();
        $this->get('/data-transfer/export/products?format=xlsx')->assertOk();
        $this->get('/data-transfer/template/customers')->assertOk();
        $this->get('/reports/export?format=csv')->assertOk();
    }

    public function test_seeded_admin_can_login_and_open_admin_panel(): void
    {
        $this->seed();

        $this->post('/login', [
            'email' => 'admin@gmail.com',
            'password' => 'admin',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('₹')->assertDontSee('$');
        $this->get('/admin')->assertOk()->assertSee('Admin Management');
    }

    public function test_user_profile_and_client_self_service_portal_in_inr(): void
    {
        $staff = $this->createUser('staff');
        $this->actingAs($staff);

        // User Profile & Password update
        $this->get('/profile')->assertOk()->assertSee('My Profile');
        $this->put('/profile', [
            'name' => 'Liam Updated',
            'phone' => '+91-9876543210',
            'job_title' => 'Sales Executive',
            'avatar_color' => '#0D9488',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Liam Updated']);

        $this->put('/profile/password', [
            'current_password' => 'Password@123',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertRedirect();

        $this->post('/logout');

        // Public User Storefront & Self-Service Order Portal
        $product = Product::create([
            'sku' => 'BP-INR-01',
            'name' => 'Indian GST Terminal',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 5000,
            'selling_price' => 10000,
            'stock_quantity' => 15,
            'low_stock_threshold' => 3,
            'status' => 'active',
        ]);

        $this->get('/portal')->assertOk()->assertSee('₹')->assertSee('Indian GST Terminal');

        $orderRes = $this->post('/portal/order', [
            'name' => 'Riya Verma',
            'email' => 'riya@example.in',
            'phone' => '+91-9811122233',
            'city' => 'Pune',
            'quantities' => [$product->id => 2],
        ]);
        $orderRes->assertRedirect();

        $product->refresh();
        $this->assertSame(13, $product->stock_quantity);

        $invoice = Invoice::firstOrFail();
        $this->get("/portal/lookup?invoice_number={$invoice->invoice_number}&email=riya@example.in")
            ->assertOk()
            ->assertSee('₹');

        $pdf = $this->get("/portal/invoice/{$invoice->id}/pdf?email=riya@example.in");
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Rs. ', $pdf->getContent());
    }

    public function test_new_user_and_admin_features_coupons_tickets_quotes_tasks_announcements(): void
    {
        $admin = $this->createUser('admin');
        $staff = $this->createUser('staff');
        $customer = Customer::create(['name' => 'Aarav Shah', 'email' => 'aarav@shah.in', 'segment' => 'regular', 'status' => 'active']);
        $product = Product::create([
            'sku' => 'SKU-NEW-1',
            'name' => 'POS Printer',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 500,
            'selling_price' => 1000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        // Admin creates Coupon, Announcement, and assigns Task to Staff
        $this->actingAs($admin);
        $this->post('/admin/coupons', [
            'code' => 'SAVE10',
            'description' => '10% off',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 500,
        ])->assertRedirect();
        $this->assertDatabaseHas('coupons', ['code' => 'SAVE10', 'is_active' => 1]);

        $this->post('/admin/announcements', [
            'title' => 'Festive Sale',
            'message' => 'Use SAVE10 on portal orders!',
            'target' => 'both',
            'type' => 'success',
        ])->assertRedirect();
        $this->assertDatabaseHas('announcements', ['title' => 'Festive Sale']);

        $this->post('/tasks', [
            'title' => 'Follow up with Aarav',
            'assigned_to' => $staff->id,
            'customer_id' => $customer->id,
            'priority' => 'high',
        ])->assertRedirect();
        $task = Task::firstOrFail();

        // Staff cannot access Admin Coupons/Tickets/Audit export
        $this->actingAs($staff);
        $this->get('/admin/coupons')->assertStatus(403);
        $this->get('/admin/tickets')->assertStatus(403);
        $this->get('/admin/audit-logs/export')->assertStatus(403);

        // Staff can manage tasks, export personal activity, and create & convert Quotations
        $this->patch("/tasks/{$task->id}/status", ['status' => 'completed'])->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
        $this->get('/profile/export-activity')->assertOk();

        $this->post('/quotations', [
            'customer_id' => $customer->id,
            'quote_date' => now()->toDateString(),
            'status' => 'accepted',
            'tax_rate' => 10,
            'discount_amount' => 0,
            'items' => [
                ['product_id' => $product->id, 'description' => 'POS Printer', 'quantity' => 2, 'unit_price' => 1000],
            ],
        ])->assertRedirect();

        $quote = Quotation::firstOrFail();
        $this->post("/quotations/{$quote->id}/convert")->assertRedirect();
        $this->assertSame('converted', $quote->fresh()->status);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $this->post('/logout');

        // Public Portal User applies coupon, places order, submits support ticket & checks history
        $this->getJson("/portal/check-coupon?code=SAVE10&subtotal=1000")
            ->assertOk()
            ->assertJsonFragment(['valid' => true, 'discount' => 100]);

        $this->post('/portal/order', [
            'name' => 'Aarav Shah',
            'email' => 'aarav@shah.in',
            'phone' => '9999988888',
            'coupon_code' => 'SAVE10',
            'quantities' => [$product->id => 1],
        ])->assertRedirect();
        $this->assertSame(1, Coupon::where('code', 'SAVE10')->firstOrFail()->used_count);

        $this->post('/portal/support', [
            'customer_name' => 'Aarav Shah',
            'customer_email' => 'aarav@shah.in',
            'subject' => 'Delivery timeline',
            'category' => 'order',
            'priority' => 'high',
            'message' => 'When will my printer arrive?',
        ])->assertRedirect();

        $ticket = SupportTicket::firstOrFail();

        // Admin replies to ticket and exports audit logs
        $this->actingAs($admin);
        $this->patch("/admin/tickets/{$ticket->id}/reply", [
            'status' => 'resolved',
            'priority' => 'high',
            'admin_reply' => 'Dispatched today via courier.',
        ])->assertRedirect();
        $this->get('/admin/audit-logs/export')->assertOk();

        // Customer sees admin reply in Portal History
        $this->post('/logout');
        $this->get('/portal/history?email=aarav@shah.in')
            ->assertOk()
            ->assertSee('Dispatched today via courier.')
            ->assertSee($ticket->ticket_number);
    }

    public function test_separate_user_login_dedicated_user_panel_avatar_and_email_password_updates(): void
    {
        $admin = $this->createUser('admin');
        $admin->update(['email' => 'boss@bizpilot.io']);

        // Admin cannot log in on User Login screen
        $this->post('/user/login', [
            'email' => 'boss@bizpilot.io',
            'password' => 'Password@123',
        ])->assertSessionHasErrors('email');

        // Admin can change own Email & Password
        $this->actingAs($admin);
        $this->put('/profile/email', [
            'email' => 'boss.updated@bizpilot.io',
            'current_password' => 'Password@123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'email' => 'boss.updated@bizpilot.io']);

        $this->put('/profile/password', [
            'current_password' => 'Password@123',
            'password' => 'AdminPass999',
            'password_confirmation' => 'AdminPass999',
        ])->assertRedirect();

        $this->post('/logout')->assertRedirect('/login');

        // Separate User Registration creates role=user & redirects to User Panel
        $regRes = $this->post('/user/register', [
            'name' => 'Kiran Patel',
            'email' => 'kiran@client.in',
            'phone' => '+91-9900112233',
            'avatar_preset' => 'preset:star',
            'password' => 'UserPass123',
            'password_confirmation' => 'UserPass123',
        ]);
        $regRes->assertRedirect('/user/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'kiran@client.in', 'role' => 'user', 'avatar_path' => 'preset:star']);

        // User cannot access Admin/Team routes
        $this->get('/dashboard')->assertStatus(403);
        $this->get('/admin')->assertStatus(403);

        // User Panel pages render cleanly
        foreach (['/user/dashboard', '/user/shop', '/user/orders', '/user/tickets', '/user/profile'] as $uri) {
            $this->get($uri)->assertOk();
        }

        // User updates Avatar, Email, and Password
        $this->put('/user/profile', [
            'name' => 'Kiran Patel Updated',
            'phone' => '+91-9900112244',
            'avatar_color' => '#4F46E5',
            'avatar_preset' => 'preset:gem',
        ])->assertRedirect();

        $this->put('/user/profile/email', [
            'email' => 'kiran.new@client.in',
            'current_password' => 'UserPass123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'kiran.new@client.in', 'avatar_path' => 'preset:gem']);

        $this->put('/user/profile/password', [
            'current_password' => 'UserPass123',
            'password' => 'NewUserPass99',
            'password_confirmation' => 'NewUserPass99',
        ])->assertRedirect();

        // Logout user redirects to /user/login and can log back in with new email & password
        $this->post('/logout')->assertRedirect('/user/login');
        $this->post('/user/login', [
            'email' => 'kiran.new@client.in',
            'password' => 'NewUserPass99',
        ])->assertRedirect('/user/dashboard');
    }

    public function test_forgot_reset_password_purchases_income_pdf_reports_notifications_multi_business_and_super_admin(): void
    {
        // 1. Forgot Password & Reset Password Flow
        $superAdmin = User::create([
            'name' => 'Super Boss',
            'email' => 'super@bizpilot.io',
            'password' => Hash::make('OldPass123'),
            'role' => 'admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->get('/forgot-password')->assertOk();
        $resetReq = $this->post('/forgot-password', ['email' => 'super@bizpilot.io']);
        $resetReq->assertRedirect();
        $previewUrl = session('reset_preview_url');
        $this->assertNotEmpty($previewUrl);

        parse_str((string) parse_url($previewUrl, PHP_URL_QUERY), $queryParams);
        $token = basename((string) parse_url($previewUrl, PHP_URL_PATH));
        $this->get("/reset-password/{$token}?email=super@bizpilot.io")->assertOk();
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'super@bizpilot.io',
            'password' => 'RecoveredPass123',
            'password_confirmation' => 'RecoveredPass123',
        ])->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'super@bizpilot.io',
            'password' => 'RecoveredPass123',
        ])->assertRedirect('/dashboard');

        // 2. Multi-Business Isolation + Purchases + Income + PDF Report
        $this->post('/businesses', [
            'business_name' => 'Business Alpha',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'AL-',
        ])->assertRedirect('/dashboard');

        $alphaCust = Customer::create(['name' => 'Alpha Exclusive Client', 'segment' => 'vip', 'status' => 'active']);
        $alphaProd = Product::create([
            'sku' => 'AL-100',
            'type' => 'product',
            'name' => 'Alpha Router',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 500,
            'selling_price' => 1000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
            'status' => 'active',
        ]);

        // Supplier & Purchase adds stock & auto-logs expense
        $this->post('/suppliers', ['name' => 'Mumbai Tech Distributors', 'company' => 'MTD Pvt Ltd'])->assertRedirect();
        $supplierId = \App\Models\Supplier::firstOrFail()->id;

        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchase_date' => now()->toDateString(),
            'status' => 'received',
            'payment_status' => 'paid',
            'tax_rate' => 18,
            'discount_amount' => 0,
            'items' => [
                ['product_id' => $alphaProd->id, 'quantity' => 10, 'unit_cost' => 500],
            ],
        ])->assertRedirect();
        $this->assertSame(15, $alphaProd->fresh()->stock_quantity);

        // Log Direct Income
        $this->post('/finance/incomes', [
            'category' => 'consulting',
            'title' => 'Alpha Setup Fee',
            'amount' => 2500,
            'income_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'received',
        ])->assertRedirect();
        $this->assertDatabaseHas('incomes', ['title' => 'Alpha Setup Fee']);

        // Reports PDF export returns valid PDF binary
        $reportPdf = $this->get('/reports/export?format=pdf');
        $reportPdf->assertOk();
        $reportPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $reportPdf->getContent());

        // AI Smart Data Entry parse & commit
        $this->post('/ai-data-entry/parse', ['raw_text' => 'Income 4500 for AMC Renewal'])->assertOk()->assertSee('Business Income Entry');
        $this->post('/ai-data-entry/commit', [
            'entity' => 'income',
            'title' => 'AMC Renewal',
            'category' => 'service',
            'amount' => 4500,
            'source' => 'Client',
            'income_date' => now()->toDateString(),
        ])->assertRedirect('/finance');
        $this->assertDatabaseHas('incomes', ['title' => 'AMC Renewal']);

        // Switch to a second business & confirm strict isolation
        $this->post('/businesses', [
            'business_name' => 'Business Beta',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'BT-',
        ])->assertRedirect('/dashboard');

        $this->get('/customers')->assertOk()->assertDontSee('Alpha Exclusive Client');

        // Payment Reminder automation & Notifications Center
        $alphaBiz = BusinessProfile::where('business_name', 'Business Alpha')->firstOrFail();
        $this->post("/businesses/{$alphaBiz->id}/switch")->assertRedirect('/dashboard');
        $this->get('/customers')->assertOk()->assertSee('Alpha Exclusive Client');

        $this->post('/automations', [
            'name' => 'Reminder Rule',
            'trigger_type' => 'payment_reminder',
        ])->assertRedirect();
        $this->post('/automations/run-all')->assertRedirect();

        $this->get('/notifications')->assertOk();
        $this->post('/notifications/read-all')->assertRedirect();

        // Super Admin Panel & Custom Role Creation
        $this->get('/super-admin')->assertOk()->assertSee('Super Admin Platform Control');
        $this->post('/super-admin/roles', [
            'name' => 'Procurement Lead',
            'description' => 'Handles suppliers and purchases',
        ])->assertRedirect();
        $this->assertDatabaseHas('roles', ['slug' => 'procurement_lead']);

        // Non-super-admin cannot access /super-admin
        $normalAdmin = $this->createUser('admin');
        $this->actingAs($normalAdmin)->get('/super-admin')->assertStatus(403);

        // Custom role (e.g. procurement_lead) can access workspace routes without 403
        $customUser = $this->createUser('procurement_lead');
        $this->actingAs($customUser)->get('/dashboard')->assertOk();
        $this->actingAs($customUser)->get('/purchases')->assertOk();

        // Portal user sees clear 403 recovery screen with Switch to Admin Login option
        $portalUser = $this->createUser('user');
        $this->actingAs($portalUser)->get('/dashboard')
            ->assertStatus(403)
            ->assertSee('Switch to Admin Login')
            ->assertSee('Go to My User Panel');
    }

    public function test_indian_gst_hsn_sac_billing_and_gstr1_export(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // Configure business state & GSTIN in Maharashtra (27)
        $this->put('/business-profile', [
            'business_name' => 'Bharat Cloud Pvt Ltd',
            'tax_id' => '27AABCU9603R1ZM',
            'state' => 'Maharashtra',
            'state_code' => '27',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'GST-',
            'fiscal_year_start' => 'April',
        ])->assertRedirect('/business-profile');

        $this->assertDatabaseHas('business_profiles', [
            'business_name' => 'Bharat Cloud Pvt Ltd',
            'state' => 'Maharashtra',
            'state_code' => '27',
        ]);

        // Intra-state customer (Maharashtra) and Inter-state customer (Karnataka)
        $this->post('/customers', [
            'name' => 'Pune Retail Co',
            'gstin' => '27AAACP1234F1Z5',
            'state' => 'Maharashtra',
            'state_code' => '27',
            'segment' => 'regular',
            'status' => 'active',
        ])->assertRedirect();

        $this->post('/customers', [
            'name' => 'Bengaluru Tech LLP',
            'gstin' => '29AAACB9876K1Z1',
            'state' => 'Karnataka',
            'state_code' => '29',
            'segment' => 'enterprise',
            'status' => 'active',
        ])->assertRedirect();

        $intraCustomer = Customer::where('name', 'Pune Retail Co')->firstOrFail();
        $interCustomer = Customer::where('name', 'Bengaluru Tech LLP')->firstOrFail();

        // Product with HSN/SAC and GST Rate
        $this->post('/products', [
            'sku' => 'GST-ERP-01',
            'name' => 'Cloud ERP Subscription',
            'hsn_sac' => '998314',
            'gst_rate' => 18,
            'category' => 'Software',
            'unit' => 'license',
            'cost_price' => 500,
            'selling_price' => 1000,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ])->assertRedirect();

        $product = Product::where('sku', 'GST-ERP-01')->firstOrFail();
        $this->assertSame('998314', $product->hsn_sac);

        // 1. Intra-state Sale + Auto Invoice -> CGST (9%) + SGST (9%)
        $this->post('/sales', [
            'customer_id' => $intraCustomer->id,
            'sale_date' => now()->toDateString(),
            'payment_method' => 'upi',
            'status' => 'completed',
            'tax_rate' => 18,
            'discount_amount' => 0,
            'generate_invoice' => 1,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1000],
            ],
        ])->assertRedirect();

        $intraInvoice = Invoice::where('customer_id', $intraCustomer->id)->firstOrFail();
        $this->assertSame('intra_state', $intraInvoice->gst_type);
        $this->assertEquals(90.00, (float) $intraInvoice->cgst_amount);
        $this->assertEquals(90.00, (float) $intraInvoice->sgst_amount);
        $this->assertEquals(0.00, (float) $intraInvoice->igst_amount);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $intraInvoice->id,
            'hsn_sac' => '998314',
        ]);

        // 2. Inter-state Direct Invoice -> IGST (18%)
        $this->post('/invoices', [
            'customer_id' => $interCustomer->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'place_of_supply' => 'Karnataka',
            'tax_rate' => 18,
            'discount_amount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Cloud ERP Enterprise License',
                    'hsn_sac' => '998314',
                    'quantity' => 2,
                    'unit_price' => 1000,
                ],
            ],
        ])->assertRedirect();

        $interInvoice = Invoice::where('customer_id', $interCustomer->id)->firstOrFail();
        $this->assertSame('inter_state', $interInvoice->gst_type);
        $this->assertSame('Karnataka', $interInvoice->place_of_supply);
        $this->assertEquals(0.00, (float) $interInvoice->cgst_amount);
        $this->assertEquals(0.00, (float) $interInvoice->sgst_amount);
        $this->assertEquals(360.00, (float) $interInvoice->igst_amount);

        // Invoice UI & PDF output include GST & HSN/SAC breakdown
        $this->get('/invoices/'.$intraInvoice->id)
            ->assertOk()
            ->assertSee('TAX INVOICE')
            ->assertSee('998314')
            ->assertSee('CGST')
            ->assertSee('SGST');

        $this->get('/invoices/'.$interInvoice->id.'/print')
            ->assertOk()
            ->assertSee('TAX INVOICE')
            ->assertSee('Karnataka')
            ->assertSee('IGST');

        $intraPdf = $this->get('/invoices/'.$intraInvoice->id.'/pdf');
        $intraPdf->assertOk();
        $intraPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('TAX INVOICE', $intraPdf->getContent());
        $this->assertStringContainsString('998314', $intraPdf->getContent());
        $this->assertStringContainsString('CGST', $intraPdf->getContent());

        // Reports GSTR-1 table + CSV & XLSX exports
        $this->get('/reports')
            ->assertOk()
            ->assertSee('GSTR-1 Outward Supplies Summary')
            ->assertSee('27AAACP1234F1Z5')
            ->assertSee('29AAACB9876K1Z1');

        $gstCsv = $this->get('/reports/gst-export?format=csv');
        $gstCsv->assertOk();
        $csvBody = $gstCsv->streamedContent();
        $this->assertStringContainsString('Customer GSTIN', $csvBody);
        $this->assertStringContainsString('Intra-State (CGST+SGST)', $csvBody);
        $this->assertStringContainsString('Inter-State (IGST)', $csvBody);
        $this->assertStringContainsString('27AAACP1234F1Z5', $csvBody);
        $this->assertStringContainsString('29AAACB9876K1Z1', $csvBody);

        $gstXlsx = $this->get('/reports/gst-export?format=xlsx');
        $gstXlsx->assertOk();
        $this->assertStringStartsWith('PK', $gstXlsx->streamedContent());
    }

    public function test_upi_qr_payment_link_whatsapp_and_email_invoice(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // Configure Business Profile with UPI ID
        $this->put('/business-profile', [
            'business_name' => 'Bharat UPI Ops',
            'tax_id' => '27AABCU9603R1ZM',
            'upi_id' => 'bharatops@okicici',
            'upi_name' => 'Bharat UPI Ops',
            'state' => 'Maharashtra',
            'state_code' => '27',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'UPI-',
            'fiscal_year_start' => 'April',
        ])->assertRedirect('/business-profile');

        $customer = Customer::create([
            'name' => 'Aarav Mehta',
            'email' => 'aarav@mehta.in',
            'phone' => '9876543210',
            'state' => 'Maharashtra',
            'state_code' => '27',
            'segment' => 'regular',
            'status' => 'active',
        ]);

        $this->post('/invoices', [
            'customer_id' => $customer->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'tax_rate' => 18,
            'discount_amount' => 0,
            'items' => [
                [
                    'description' => 'Annual SaaS Plan',
                    'hsn_sac' => '998314',
                    'quantity' => 1,
                    'unit_price' => 1000,
                ],
            ],
        ])->assertRedirect();

        $invoice = Invoice::where('customer_id', $customer->id)->firstOrFail();
        $this->assertNotEmpty($invoice->payment_token);

        // Invoice page renders QR SVG, UPI deep link, WhatsApp share link (919876543210), and payment link
        $this->get('/invoices/'.$invoice->id)
            ->assertOk()
            ->assertSee('bharatops@okicici')
            ->assertSee('<svg', false)
            ->assertSee('upi://pay?', false)
            ->assertSee('https://wa.me/919876543210?', false)
            ->assertSee('/pay/'.$invoice->payment_token)
            ->assertSee('Email Invoice PDF');

        // Send Invoice Email sends Mail with PDF attachment
        $this->post('/invoices/'.$invoice->id.'/send-email')
            ->assertRedirect();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\InvoiceMail::class, function ($mail) {
            return $mail->hasTo('aarav@mehta.in') && count($mail->attachments()) === 1;
        });

        $invoice->refresh();
        $this->assertNotNull($invoice->emailed_at);

        // Log out and verify public payment link (/pay/{token}) & PDF download & UTR payment confirmation
        $this->post('/logout');

        $this->get('/pay/'.$invoice->payment_token)
            ->assertOk()
            ->assertSee('TAX INVOICE')
            ->assertSee('bharatops@okicici')
            ->assertSee('<svg', false)
            ->assertSee('upi://pay?', false)
            ->assertSee('Confirm Payment');

        $publicPdf = $this->get('/pay/'.$invoice->payment_token.'/pdf');
        $publicPdf->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $publicPdf->getContent());

        // Portal lookup shows TAX INVOICE, GST, HSN/SAC & Pay Now (UPI QR)
        $this->get('/portal/lookup?invoice_number='.urlencode($invoice->invoice_number).'&email=aarav@mehta.in')
            ->assertOk()
            ->assertSee('TAX INVOICE')
            ->assertSee('998314')
            ->assertSee('CGST')
            ->assertSee('Pay Now (UPI QR)')
            ->assertSee('/pay/'.$invoice->payment_token);

        // Customer Panel (/user/dashboard & /user/orders) shows Pay / UPI QR links
        $portalCustomerUser = User::create([
            'name' => 'Aarav Mehta',
            'email' => 'aarav@mehta.in',
            'password' => Hash::make('Password@123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        $this->actingAs($portalCustomerUser)->get('/user/orders')
            ->assertOk()
            ->assertSee('Pay / UPI QR')
            ->assertSee('/pay/'.$invoice->payment_token);
        $this->actingAs($portalCustomerUser)->get('/user/dashboard')
            ->assertOk()
            ->assertSee('Pay UPI');
        $this->post('/logout');

        // Customer submits UPI UTR reference
        $this->post('/pay/'.$invoice->payment_token.'/confirm', [
            'amount' => 1180.00,
            'upi_reference' => 'UTR432198765432',
        ])->assertRedirect('/pay/'.$invoice->payment_token);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('UTR432198765432', $invoice->upi_utr_submitted);
        $this->assertEquals(0.0, $invoice->balanceDue());
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'upi',
            'reference' => 'UTR432198765432',
            'status' => 'completed',
        ]);

        // Custom merchant QR image upload renders on Invoice & Print & Pay Link
        $this->actingAs($admin);
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $qrTmp = tempnam(sys_get_temp_dir(), 'qr_').'.png';
        file_put_contents($qrTmp, $pngBytes);
        $qrUpload = new UploadedFile($qrTmp, 'gpay-qr.png', 'image/png', null, true);

        $this->put('/business-profile', [
            'business_name' => 'Bharat UPI Ops',
            'upi_id' => 'bharatops@okicici',
            'upi_qr_image' => $qrUpload,
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 18,
            'invoice_prefix' => 'UPI-',
            'fiscal_year_start' => 'April',
        ])->assertRedirect('/business-profile');
        @unlink($qrTmp);

        $biz = BusinessProfile::firstOrFail();
        $this->assertNotNull($biz->upi_qr_image);
        $this->assertStringStartsWith('uploads/qr/', $biz->upi_qr_image);
        $this->get('/invoices/'.$invoice->id)->assertOk()->assertSee($biz->upi_qr_image);

        // Clean up test-uploaded file
        @unlink(public_path($biz->upi_qr_image));
    }

    public function test_strict_role_session_isolation_cache_headers_and_redirection(): void
    {
        $admin = $this->createUser('admin');
        $staff = $this->createUser('staff');
        $manager = $this->createUser('manager');
        $portalUser = $this->createUser('user');

        // Failed login records in login_histories
        $this->post('/login', ['email' => $admin->email, 'password' => 'WrongPassword'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseHas('login_histories', ['email' => $admin->email, 'event' => 'failed_login', 'succeeded' => false]);

        // Admin logs in -> strict no-store cache headers & lands on dashboard
        $this->post('/login', ['email' => $admin->email, 'password' => 'Password@123'])
            ->assertRedirect('/dashboard');
        $dashRes = $this->get('/dashboard');
        $dashRes->assertOk()->assertSee('Executive Operations');
        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        // Admin visits /user/dashboard -> blocked cleanly (403)
        $this->get('/user/dashboard')->assertStatus(403);

        // Admin logs out cleanly, then Portal User visits /finance (sets intended) and signs in -> strictly /user/dashboard
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/finance')->assertRedirect('/login');
        $this->post('/user/login', ['email' => $portalUser->email, 'password' => 'Password@123'])
            ->assertRedirect('/user/dashboard');
        $this->get('/dashboard')->assertStatus(403);
        $this->get('/finance')->assertStatus(403);
        $this->get('/staff/dashboard')->assertStatus(403);

        // Staff logs in cleanly -> staff workspace, blocked from /admin/settings and /user/dashboard
        $this->post('/logout')->assertRedirect('/user/login');
        $this->post('/login', ['email' => $staff->email, 'password' => 'Password@123'])
            ->assertRedirect('/dashboard');
        $this->get('/staff/dashboard')->assertOk()->assertSee('Staff Workspace');
        $this->get('/admin/settings')->assertStatus(403);
        $this->get('/user/dashboard')->assertStatus(403);

        // Manager logs in cleanly -> manager supervision dashboard + feedback/content CMS
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => $manager->email, 'password' => 'Password@123'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Operations Manager');
        $this->get('/admin/feedback')->assertOk();
        $this->get('/admin/content')->assertOk();
        $this->get('/admin')->assertStatus(403);
    }

    public function test_upgraded_customer_user_panel_support_inquiry_feedback_and_deletion_workflow(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = $this->createUser('user');
        $product = Product::create([
            'sku' => 'SAAS-99',
            'name' => 'GreenSaaS Annual',
            'category' => 'Software',
            'unit' => 'license',
            'cost_price' => 100,
            'selling_price' => 500,
            'stock_quantity' => 25,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);

        // Portal User uses Shop Favorites, Inquiries, Feedback, Settings, Verification, Data Export
        $this->actingAs($portalUser);
        $this->post('/user/favorites/'.$product->id)->assertRedirect();
        $this->assertDatabaseHas('user_favorites', ['user_id' => $portalUser->id, 'product_id' => $product->id]);

        $this->post('/user/tickets', [
            'subject' => 'GST Invoice Download Issue',
            'category' => 'billing',
            'priority' => 'high',
            'message' => 'Please verify my billing GSTIN on INV-101.',
        ])->assertRedirect();

        $ticket = \App\Models\SupportTicket::where('customer_email', $portalUser->email)->firstOrFail();

        $this->post('/user/inquiries', [
            'category' => 'pricing',
            'subject' => 'Enterprise 50-Seat Quote',
            'message' => 'Need pricing for 50 users.',
        ])->assertRedirect();

        $inquiry = \App\Models\Inquiry::where('user_id', $portalUser->id)->firstOrFail();

        $this->post('/user/feedback', [
            'category' => 'feature',
            'rating' => 5,
            'subject' => 'Add Slack Alerts',
            'message' => 'Love the green interface! Would love Slack webhooks.',
        ])->assertRedirect();

        $feedback = \App\Models\Feedback::where('user_id', $portalUser->id)->firstOrFail();

        // User settings, notifications, activity, help, whats-new, downloads, verification, export
        $this->put('/user/settings', [
            'preferred_theme' => 'dark',
            'preferred_language' => 'hi',
            'notify_tickets' => 1,
        ])->assertRedirect();
        $portalUser->refresh();
        $this->assertSame('dark', $portalUser->preferred_theme);
        $this->assertSame('hi', $portalUser->preferred_language);

        foreach (['/user/activity', '/user/notifications', '/user/whats-new', '/user/help', '/user/downloads', '/user/settings'] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->post('/user/profile/verify')->assertRedirect();
        $this->post('/user/profile/logout-all')->assertRedirect();
        $exportJson = $this->get('/user/profile/export-data');
        $exportJson->assertOk();
        $this->assertStringContainsString($portalUser->email, $exportJson->getContent());

        // Admin adds Internal Note + Public Reply to Ticket, Converts Inquiry & Feedback
        $this->actingAs($admin);
        $this->patch('/admin/tickets/'.$ticket->id.'/reply', [
            'status' => 'in_progress',
            'priority' => 'high',
            'admin_reply' => 'Internal escalation check only',
            'is_internal_note' => 1,
        ])->assertRedirect();

        $this->patch('/admin/tickets/'.$ticket->id.'/reply', [
            'status' => 'resolved',
            'priority' => 'high',
            'admin_reply' => 'We updated your billing GSTIN and re-issued the PDF.',
        ])->assertRedirect();

        $this->post('/admin/inquiries/'.$inquiry->id.'/convert')->assertRedirect();
        $this->assertDatabaseHas('customers', ['email' => $portalUser->email]);

        $this->post('/admin/feedback/'.$feedback->id.'/convert-task')->assertRedirect();
        $this->assertDatabaseHas('feedbacks', ['id' => $feedback->id, 'status' => 'in_development']);

        // User views ticket thread -> sees public reply, NEVER sees internal note, then rates 5 stars
        $this->actingAs($portalUser);
        $this->get('/user/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('We updated your billing GSTIN')
            ->assertDontSee('Internal escalation check only');

        $this->post('/user/tickets/'.$ticket->id.'/rate', ['rating' => 5, 'rating_comment' => 'Super fast!'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_tickets', ['id' => $ticket->id, 'rating' => 5]);

        // Account Deletion Workflow: request -> cancel -> request -> Admin approve
        $this->post('/user/privacy/request-deletion', [
            'reason' => 'Testing deletion',
            'current_password' => 'Password@123',
        ])->assertRedirect();
        $delReq = \App\Models\AccountDeletionRequest::where('user_id', $portalUser->id)->firstOrFail();
        $this->post('/user/privacy/cancel-deletion/'.$delReq->id)->assertRedirect();
        $this->assertDatabaseHas('account_deletion_requests', ['id' => $delReq->id, 'status' => 'cancelled']);

        $this->post('/user/privacy/request-deletion', [
            'reason' => 'Closing account permanently',
            'current_password' => 'Password@123',
        ])->assertRedirect();
        $delReq2 = \App\Models\AccountDeletionRequest::where('user_id', $portalUser->id)->where('status', 'pending')->firstOrFail();

        $this->actingAs($admin)->patch('/admin/deletions/'.$delReq2->id, [
            'decision' => 'approved',
            'admin_decision_notes' => 'Processed per GDPR/DPDP compliance.',
        ])->assertRedirect();

        $portalUser->refresh();
        $this->assertSame('inactive', $portalUser->status);
    }

    public function test_admin_settings_cms_audit_search_and_backup_manager(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = $this->createUser('user');
        Customer::create(['name' => 'Emerald Corp', 'email' => 'hello@emerald.in', 'segment' => 'vip', 'status' => 'active']);

        $this->actingAs($admin);

        // Universal Search Results page
        $this->get('/search/results?q=Emerald')
            ->assertOk()
            ->assertSee('Emerald Corp');

        // Content CMS publish & visible in User Help Center
        $this->post('/admin/content', [
            'type' => 'faq',
            'title' => 'How to enable Dark Mode?',
            'body' => 'Click the theme toggle or visit Settings.',
        ])->assertRedirect();

        $this->get('/admin/audit-logs')->assertOk();
        $this->get('/admin/deletions')->assertOk();
        $this->get('/admin/settings')->assertOk();

        // Create & cleanup database backup via BackupService
        $this->post('/admin/backups', ['type' => 'db'])->assertRedirect();
        $latestSql = collect(glob(storage_path('app/backups/bizpilot_db_*.sql')))->sort()->last();
        $this->assertNotNull($latestSql);
        $this->get('/admin/backups/'.basename($latestSql))->assertOk();
        @unlink($latestSql);

        // Maintenance mode blocks normal user (503), allows Admin (200), then disable
        $this->put('/admin/settings', [
            'business_name' => 'BizPilot Emerald SaaS',
            'app_version' => '2.1.0',
            'maintenance_mode' => 1,
        ])->assertRedirect();

        $this->actingAs($portalUser)->get('/user/dashboard')->assertStatus(503);
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Emerald SaaS',
            'app_version' => '2.1.0',
        ])->assertRedirect();
        $this->actingAs($portalUser)->get('/user/dashboard')->assertOk();
    }

    public function test_live_localization_smtp_messaging_ai_settings_and_receipt_ocr(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = $this->createUser('user');
        $customer = Customer::create([
            'name' => 'Priya Sharma',
            'email' => 'priya@example.in',
            'phone' => '9876543210',
            'status' => 'active',
        ]);

        // 1. Multi-language switcher & User Panel persistence
        $this->actingAs($admin);
        $this->get('/locale/hi')->assertRedirect();
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('डैशबोर्ड')
            ->assertSee('ग्राहक (CRM)')
            ->assertSee('बिक्री ऑर्डर');

        $this->get('/locale/es')->assertRedirect();
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Panel Principal')
            ->assertSee('Clientes (CRM)');

        $this->get('/locale/en')->assertRedirect();

        $this->actingAs($portalUser)->put('/user/settings', [
            'preferred_theme' => 'dark',
            'preferred_language' => 'hi',
        ])->assertRedirect();
        $this->actingAs($portalUser)->get('/user/dashboard')
            ->assertOk()
            ->assertSee('दुकान')
            ->assertSee('ऑर्डर');

        // 2. Live Mail, WhatsApp & AI settings persistence + secret preservation + Test Email & Test AI
        Mail::fake();
        Http::fake([
            'https://api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'OK']]],
            ], 200),
            'https://hooks.bizpilot.test/*' => Http::response(['delivered' => true], 200),
        ]);

        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Live Ops',
            'app_version' => '2.2.0',
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.test',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'mailer@bizpilot.test',
            'mail_password' => 'super-secret-smtp-pass',
            'mail_from_address' => 'noreply@bizpilot.test',
            'mail_from_name' => 'BizPilot Support',
            'wa_mode' => 'webhook',
            'wa_webhook_url' => 'https://hooks.bizpilot.test/whatsapp',
            'ai_provider' => 'openai',
            'ai_model' => 'gpt-4o-mini',
            'ai_base_url' => 'https://api.openai.com/v1',
            'ai_api_key' => 'sk-test-openai-secret',
        ])->assertRedirect();

        // Resave settings with blank secret fields -> secrets must remain intact
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Live Ops',
            'app_version' => '2.2.0',
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.test',
            'ai_provider' => 'openai',
            'ai_model' => 'gpt-4o-mini',
        ])->assertRedirect();

        $profile = BusinessProfile::current()->fresh();
        $this->assertSame('super-secret-smtp-pass', $profile->mail_settings['password'] ?? null);
        $this->assertSame('sk-test-openai-secret', $profile->ai_settings['api_key'] ?? null);

        $this->actingAs($admin)->post('/admin/settings/test-email', [
            'test_email' => 'owner@bizpilot.test',
        ])->assertRedirect()->assertSessionHas('success');
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $mail) => $mail->hasTo('owner@bizpilot.test'));

        $this->actingAs($admin)->post('/admin/settings/test-ai')
            ->assertRedirect()
            ->assertSessionHas('success', 'OpenAI (gpt-4o-mini) connected successfully.');

        // 3. Support Ticket reply, Inquiry response & Payment Reminder dispatch email + WhatsApp webhook
        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-LIVE-001',
            'customer_id' => $customer->id,
            'customer_name' => $portalUser->name,
            'customer_email' => $portalUser->email,
            'subject' => 'Invoice GST Clarification',
            'category' => 'billing',
            'priority' => 'high',
            'status' => 'open',
            'message' => 'Need GST breakdown on last invoice.',
        ]);

        $this->actingAs($admin)->patch("/admin/tickets/{$ticket->id}/reply", [
            'status' => 'in_progress',
            'priority' => 'high',
            'admin_reply' => 'We attached the GST breakup and sent a copy.',
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $mail) => $mail->hasTo($portalUser->email));

        $inquiry = Inquiry::create([
            'inquiry_number' => 'INQ-LIVE-001',
            'name' => 'Priya Sharma',
            'email' => 'priya@example.in',
            'category' => 'pricing',
            'subject' => 'Bulk Plan Quote',
            'message' => 'Can we get enterprise pricing?',
            'status' => 'new',
        ]);
        $this->actingAs($admin)->patch("/admin/inquiries/{$inquiry->id}", [
            'status' => 'responded',
            'admin_response' => 'Enterprise tier quote is Rs 14,999/month.',
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $mail) => $mail->hasTo('priya@example.in'));

        $overdueInvoice = Invoice::create([
            'invoice_number' => 'INV-REM-001',
            'customer_id' => $customer->id,
            'user_id' => $admin->id,
            'issue_date' => now()->subDays(12)->toDateString(),
            'due_date' => now()->subDays(2)->toDateString(),
            'status' => 'overdue',
            'subtotal' => 5000,
            'tax_amount' => 900,
            'total_amount' => 5900,
            'paid_amount' => 0,
            'payment_token' => 'tok-rem-001-live',
        ]);
        $reminderRule = AutomationRule::create([
            'name' => 'Test Payment Reminder Dispatch',
            'trigger_type' => 'payment_reminder',
            'action_type' => 'notify',
            'description' => 'Email & WhatsApp customer',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->post("/automations/{$reminderRule->id}/run")->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $mail) => $mail->hasTo('priya@example.in'));

        // Switch AI provider back to local so OCR tests exercise local/text & offline fallback cleanly
        $profile->update([
            'ai_settings' => ['provider' => 'local', 'model' => 'gpt-4o-mini', 'base_url' => null, 'api_key' => null],
        ]);

        // 4. Receipt / Bill OCR Scanner upload (TXT bill + image upload fallback)
        $txtBill = UploadedFile::fake()->createWithContent(
            'vendor_bill_office.txt',
            "Office Supplies Mart\nReceipt #441\nTotal: Rs 2450 paid for printer cartridges"
        );
        $this->actingAs($admin)->post('/ai-data-entry/parse', [
            'receipt_file' => $txtBill,
        ])->assertOk()
            ->assertSee('Office Supplies Mart')
            ->assertSee('2450');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $imgBill = UploadedFile::fake()->createWithContent('electricity_bill.png', $pngBytes);
        $this->actingAs($admin)->post('/ai-data-entry/parse', [
            'receipt_file' => $imgBill,
            'raw_text' => 'Paid Rs 3200 for electricity bill via UPI',
        ])->assertOk()
            ->assertSee('3200')
            ->assertSee('electricity');

        // Cleanup receipt files written during test
        foreach (glob(public_path('uploads/receipts/*')) ?: [] as $uploadedReceipt) {
            @unlink($uploadedReceipt);
        }
        $this->assertNotNull($overdueInvoice->id);
    }

    public function test_automatic_whatsapp_on_registered_numbers_and_one_click_revert(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = User::create([
            'name' => 'Rahul Verma',
            'email' => 'rahul.user@bizpilot.test',
            'phone' => '9876543210',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);
        $customer = Customer::create([
            'name' => 'Aarti Patel',
            'email' => 'aarti@pateltraders.in',
            'phone' => '9811122334',
            'status' => 'active',
        ]);

        Http::fake([
            'https://hooks.bizpilot.test/*' => Http::response(['ok' => true], 200),
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test1']]], 200),
        ]);

        // Switching to Meta Cloud must succeed even if wa_webhook_url has non-URL text or invisible chars in ID
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Live Ops',
            'app_version' => '2.2.0',
            'wa_controls_present' => 1,
            'wa_mode' => 'meta_cloud',
            'wa_webhook_url' => 'not-a-url-ignored',
            'wa_phone_number_id' => "\u{2066}1573483589175655\u{2069}",
            'wa_access_token' => 'EAA_test_token_12345',
            'wa_auto_enabled' => 1,
            'wa_events' => ['orders' => 1, 'invoices' => 1, 'payments' => 1, 'tickets' => 1, 'inquiries' => 1, 'reminders' => 1],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/settings/test-whatsapp', [
            'test_phone' => '6354493001',
        ])->assertRedirect()->assertSessionHas('success');

        Http::assertSent(fn ($req) => $req->url() === 'https://graph.facebook.com/v19.0/1573483589175655/messages' && $req['to'] === '916354493001');

        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Live Ops',
            'app_version' => '2.2.0',
            'wa_controls_present' => 1,
            'wa_mode' => 'webhook',
            'wa_webhook_url' => 'https://hooks.bizpilot.test/wa',
            'wa_auto_enabled' => 1,
            'wa_events' => [
                'orders' => 1,
                'invoices' => 1,
                'payments' => 1,
                'tickets' => 1,
                'inquiries' => 1,
                'reminders' => 1,
                'welcome' => 1,
            ],
        ])->assertRedirect();

        // 1. Test WhatsApp button
        $this->actingAs($admin)->post('/admin/settings/test-whatsapp', [
            'test_phone' => '9876543210',
        ])->assertRedirect()->assertSessionHas('success');

        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa' && $req['phone'] === '919876543210');

        // 2. Ticket reply auto-resolves registered user phone by email when ticket has no direct phone
        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-WA-001',
            'customer_name' => $portalUser->name,
            'customer_email' => $portalUser->email,
            'subject' => 'WhatsApp Alert Check',
            'category' => 'general',
            'priority' => 'medium',
            'status' => 'open',
            'message' => 'Please confirm on WhatsApp.',
        ]);
        $this->actingAs($admin)->patch("/admin/tickets/{$ticket->id}/reply", [
            'status' => 'in_progress',
            'priority' => 'medium',
            'admin_reply' => 'Ticket confirmed and queued.',
        ])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa'
            && $req['phone'] === '919876543210'
            && str_contains($req['message'], 'TKT-WA-001'));

        // 3. New invoice + payment receipt automatically send WhatsApp to Customer's registered phone
        $this->actingAs($admin)->post('/invoices', [
            'customer_id' => $customer->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'tax_rate' => 18,
            'items' => [[
                'description' => 'Annual Subscription',
                'quantity' => 1,
                'unit_price' => 1000,
            ]],
        ])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa'
            && $req['phone'] === '919811122334'
            && str_contains($req['message'], 'New Invoice'));

        $invoice = Invoice::latest('id')->first();
        $this->actingAs($admin)->post('/finance/payments', [
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'amount' => 500,
            'payment_method' => 'upi',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa'
            && $req['phone'] === '919811122334'
            && str_contains($req['message'], 'Payment Received'));

        // 3b. Creating a new user account via Admin or Customer Registration auto-sends Welcome WhatsApp
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Member One',
            'email' => 'newmember1@bizpilot.test',
            'role' => 'user',
            'status' => 'active',
            'phone' => '9898989898',
            'password' => 'password123',
        ])->assertRedirect();
        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa'
            && $req['phone'] === '919898989898'
            && str_contains($req['message'], 'Welcome'));

        auth()->logout();
        $this->post('/user/register', [
            'name' => 'Portal Signup Two',
            'email' => 'portalsignup2@bizpilot.test',
            'phone' => '9797979797',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();
        Http::assertSent(fn ($req) => $req->url() === 'https://hooks.bizpilot.test/wa'
            && $req['phone'] === '919797979797'
            && str_contains($req['message'], 'Welcome'));

        // 4. 1-click Revert turns OFF auto-WhatsApp while keeping webhook URL intact
        $this->actingAs($admin)->post('/admin/settings/whatsapp-off')
            ->assertRedirect()
            ->assertSessionHas('success');

        $profile = BusinessProfile::current()->fresh();
        $this->assertSame('link_only', $profile->whatsapp_settings['mode'] ?? null);
        $this->assertFalse((bool) ($profile->whatsapp_settings['auto_enabled'] ?? true));
        $this->assertSame('https://hooks.bizpilot.test/wa', $profile->whatsapp_settings['webhook_url'] ?? null);

        // Sending invoice after revert must NOT call external webhook
        $sentBefore = count(Http::recorded());
        $this->actingAs($admin)->post('/invoices', [
            'customer_id' => $customer->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'tax_rate' => 18,
            'items' => [[
                'description' => 'After Revert Item',
                'quantity' => 1,
                'unit_price' => 500,
            ]],
        ])->assertRedirect();
        $this->assertCount($sentBefore, Http::recorded());
    }

    public function test_automatic_email_alerts_and_gmail_preset_toggles(): void
    {
        $admin = $this->createUser('admin');

        Mail::fake();

        // 1. Save Gmail SMTP config (with spaces in App Password) + auto-email toggles
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Mail Only',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'bizpilot.test@gmail.com',
            'mail_password' => 'abcd efgh ijkl mnop',
            'mail_from_address' => 'bizpilot.test@gmail.com',
            'mail_auto_enabled' => 1,
            'mail_events' => [
                'welcome' => 1,
                'orders' => 1,
                'invoices' => 1,
                'payments' => 1,
                'tickets' => 1,
                'inquiries' => 1,
                'reminders' => 1,
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $customer = Customer::create([
            'name' => 'Kiran Joshi',
            'email' => 'kiran@joshi.in',
            'phone' => '9876501234',
            'status' => 'active',
        ]);
        $product = Product::create([
            'sku' => 'SKU-MAIL-1',
            'name' => 'Cloud Audit Plan',
            'category' => 'Services',
            'price' => 1500,
            'cost_price' => 500,
            'stock_quantity' => 20,
            'low_stock_threshold' => 2,
            'type' => 'service',
            'status' => 'active',
        ]);

        $profile = BusinessProfile::current()->fresh();
        $this->assertSame('abcdefghijklmnop', $profile->mail_settings['password'] ?? null);
        $this->assertTrue((bool) ($profile->mail_settings['auto_enabled'] ?? false));

        // 2. Admin creates user -> Welcome Email sent
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Rohan Mehta',
            'email' => 'rohan.mehta@example.in',
            'role' => 'staff',
            'status' => 'active',
            'password' => 'password123',
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('rohan.mehta@example.in'));

        // 3. New invoice + payment receipt + portal order each send CustomerUpdateMail
        $this->actingAs($admin)->post('/invoices', [
            'customer_id' => $customer->id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'tax_rate' => 18,
            'items' => [['description' => 'Audit Fee', 'quantity' => 1, 'unit_price' => 1000]],
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('kiran@joshi.in'));

        $invoice = Invoice::latest('id')->first();
        $this->actingAs($admin)->post('/finance/payments', [
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'amount' => 400,
            'payment_method' => 'upi',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('kiran@joshi.in') && str_contains($m->mailSubject, 'Payment Receipt'));

        auth()->logout();
        $this->post('/user/register', [
            'name' => 'Meera Nair',
            'email' => 'meera.nair@example.in',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('meera.nair@example.in'));

        $this->post('/portal/order', [
            'name' => 'Meera Nair',
            'email' => 'meera.nair@example.in',
            'phone' => '9876509988',
            'quantities' => [$product->id => 1],
        ])->assertRedirect();
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('meera.nair@example.in') && str_contains($m->mailSubject, 'Order Confirmed'));

        // 4. Turn OFF auto-emails -> creating a new user does NOT send Welcome email, while Test Email still sends
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Mail Only',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_auto_enabled' => 0,
            'mail_events' => [],
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Silent User',
            'email' => 'silent.user@example.in',
            'role' => 'user',
            'status' => 'active',
            'password' => 'password123',
        ])->assertRedirect();
        Mail::assertNotSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('silent.user@example.in'));

        $this->actingAs($admin)->post('/admin/settings/test-email', [
            'test_email' => 'silent.user@example.in',
        ])->assertRedirect()->assertSessionHas('success');
        Mail::assertSent(CustomerUpdateMail::class, fn (CustomerUpdateMail $m) => $m->hasTo('silent.user@example.in'));
    }

    public function test_product_photo_upload_displays_across_inventory_shop_and_portal(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = $this->createUser('user');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $photo = UploadedFile::fake()->createWithContent('smart_printer.png', $pngBytes);

        $this->actingAs($admin)->post('/products', [
            'sku' => 'SKU-IMG-01',
            'type' => 'product',
            'name' => 'Smart Thermal Printer',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 2500,
            'selling_price' => 3999,
            'stock_quantity' => 15,
            'low_stock_threshold' => 3,
            'status' => 'active',
            'image_file' => $photo,
        ])->assertRedirect();

        $product = Product::where('sku', 'SKU-IMG-01')->firstOrFail();
        $this->assertNotNull($product->image_path);
        $this->assertFileExists(public_path($product->image_path));

        $this->actingAs($admin)->get('/products')
            ->assertOk()
            ->assertSee($product->image_path);

        $this->actingAs($portalUser)->get('/user/shop')
            ->assertOk()
            ->assertSee($product->image_path);

        $this->get('/portal')
            ->assertOk()
            ->assertSee($product->image_path);

        // Remove product photo via update
        $oldFile = public_path($product->image_path);
        $this->actingAs($admin)->put("/products/{$product->id}", [
            'sku' => 'SKU-IMG-01',
            'type' => 'product',
            'name' => 'Smart Thermal Printer',
            'category' => 'Hardware',
            'unit' => 'pcs',
            'cost_price' => 2500,
            'selling_price' => 3999,
            'low_stock_threshold' => 3,
            'status' => 'active',
            'remove_image' => 1,
        ])->assertRedirect();

        $product->refresh();
        $this->assertNull($product->image_path);
        $this->assertFileDoesNotExist($oldFile);
    }

    public function test_https_email_drivers_for_railway_cloud(): void
    {
        $admin = $this->createUser('admin');
        Http::fake([
            'https://script.google.com/macros/s/AKfycbTest/*' => Http::response(['ok' => true], 200),
            'https://script.google.com/macros/s/AKfycbFail/*' => Http::response('forbidden', 200),
            'https://script.google.com/macros/s/AKfycbHtml/*' => Http::response('<!doctype html><html>Sign in</html>', 200),
            'https://api.brevo.com/*' => Http::response(['messageId' => '<brevo-test>'], 201),
        ]);

        // 1. Gmail Apps Script HTTPS Relay driver (works over port 443 without SMTP)
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Cloud',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'email_webhook',
            'mail_host' => 'https://script.google.com/macros/s/AKfycbTest/exec',
            'mail_password' => 'relay-secret-123',
            'mail_from_address' => 'krunalzala20065@gmail.com',
            'mail_auto_enabled' => 1,
            'mail_events' => ['welcome' => 1, 'orders' => 1, 'invoices' => 1, 'payments' => 1, 'tickets' => 1, 'inquiries' => 1, 'reminders' => 1],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/settings/test-email', [
            'test_email' => 'customer@example.in',
        ])->assertRedirect()->assertSessionHas('success');

        Http::assertSent(fn ($req) => $req->url() === 'https://script.google.com/macros/s/AKfycbTest/exec'
            && $req['to'] === 'customer@example.in'
            && $req['secret'] === 'relay-secret-123'
            && str_contains($req['html'], 'SMTP &amp; Mail Delivery Test'));

        // 2. Brevo Free HTTPS API driver
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Cloud',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'brevo',
            'mail_password' => 'xkeysib-test-brevo-key',
            'mail_from_address' => 'krunalzala20065@gmail.com',
            'mail_auto_enabled' => 1,
            'mail_events' => ['welcome' => 1],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Cloud Signup',
            'email' => 'cloudsignup@example.in',
            'role' => 'user',
            'status' => 'active',
            'password' => 'password123',
        ])->assertRedirect();

        Http::assertSent(fn ($req) => $req->url() === 'https://api.brevo.com/v3/smtp/email'
            && $req['to'][0]['email'] === 'cloudsignup@example.in'
            && $req->hasHeader('api-key', 'xkeysib-test-brevo-key'));

        // 3. Detect Google Apps Script returning HTTP 200 "forbidden" or HTML login page instead of silently claiming success
        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Cloud',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'email_webhook',
            'mail_host' => 'https://script.google.com/macros/s/AKfycbFail/exec',
            'mail_password' => 'wrong-secret',
            'mail_from_address' => 'krunalzala20065@gmail.com',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/settings/test-email', [
            'test_email' => 'customer@example.in',
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Cloud',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'email_webhook',
            'mail_host' => 'https://script.google.com/macros/s/AKfycbHtml/exec',
            'mail_password' => 'relay-secret-123',
            'mail_from_address' => 'krunalzala20065@gmail.com',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/settings/test-email', [
            'test_email' => 'customer@example.in',
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_customer_statement_pdf_and_overdue_aging_bulk_reminders(): void
    {
        $admin = $this->createUser('admin');
        Http::fake([
            'https://api.brevo.com/*' => Http::response(['messageId' => '<reminder-ok>'], 201),
            'https://wa.test/*' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($admin)->put('/admin/settings', [
            'business_name' => 'BizPilot Collections',
            'app_version' => '2.2.0',
            'mail_controls_present' => 1,
            'mail_mailer' => 'brevo',
            'mail_password' => 'xkeysib-test-key',
            'mail_from_address' => 'billing@bizpilot.in',
            'mail_auto_enabled' => 1,
            'mail_events' => ['reminders' => 1],
            'wa_mode' => 'webhook',
            'wa_webhook_url' => 'https://wa.test/send',
            'wa_auto_enabled' => 1,
            'wa_events' => ['reminders' => 1],
        ])->assertRedirect();

        $cust = Customer::create([
            'business_id' => $admin->business_id,
            'name' => 'Overdue Traders',
            'company' => 'Overdue Traders LLP',
            'email' => 'overdue@traders.in',
            'phone' => '+919876543211',
            'segment' => 'regular',
            'status' => 'active',
        ]);

        $inv = Invoice::create([
            'business_id' => $admin->business_id,
            'customer_id' => $cust->id,
            'invoice_number' => 'INV-AGING-001',
            'issue_date' => now()->subDays(60)->toDateString(),
            'due_date' => now()->subDays(45)->toDateString(),
            'subtotal' => 2000,
            'tax_rate' => 18,
            'tax_amount' => 360,
            'total_amount' => 2360,
            'paid_amount' => 500,
            'status' => 'overdue',
            'payment_token' => 'tok-aging-001',
        ]);

        \App\Models\Payment::create([
            'business_id' => $admin->business_id,
            'invoice_id' => $inv->id,
            'customer_id' => $cust->id,
            'payment_number' => 'PAY-AGING-001',
            'amount' => 500,
            'payment_date' => now()->subDays(30)->toDateString(),
            'payment_method' => 'upi',
            'status' => 'completed',
        ]);

        // 1. Download Customer Account Statement PDF
        $pdfRes = $this->actingAs($admin)->get("/customers/{$cust->id}/statement-pdf");
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());
        $this->assertStringContainsString('ACCOUNT STATEMENT', $pdfRes->getContent());
        $this->assertStringContainsString('INV-AGING-001', $pdfRes->getContent());

        // 2. View Overdue Due-Aging Report on Reports page
        $this->actingAs($admin)->get('/reports')
            ->assertOk()
            ->assertSee('Overdue Due-Aging Report')
            ->assertSee('Overdue Traders')
            ->assertSee('31-60 Days')
            ->assertSee('INV-AGING-001');

        // 3. Send 1-click Bulk Overdue Reminders (Email + WhatsApp)
        $this->actingAs($admin)->post('/reports/overdue-reminders')
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(fn ($req) => $req->url() === 'https://api.brevo.com/v3/smtp/email'
            && $req['to'][0]['email'] === 'overdue@traders.in');
        Http::assertSent(fn ($req) => $req->url() === 'https://wa.test/send'
            && $req['phone'] === '919876543211'
            && str_contains($req['message'], 'INV-AGING-001'));
    }

    public function test_electronics_store_catalog_coupons_and_launch_banner(): void
    {
        $admin = $this->createUser('admin');
        $biz = BusinessProfile::firstOrCreate(
            ['id' => $admin->business_id ?: 1],
            ['business_name' => 'BizPilot Gadgets', 'currency' => 'INR', 'currency_symbol' => '₹', 'default_tax_rate' => 18]
        );
        \App\Services\DefaultCatalogService::applyStorefrontCatalogAndOffers($biz->id, $admin->id);

        $this->get('/portal')
            ->assertOk()
            ->assertSee('ProSound ANC Wireless Earbuds')
            ->assertSee('AmoFit Ultra Smartwatch (AMOLED)')
            ->assertSee('WELCOME10')
            ->assertSee('FESTIVE200')
            ->assertSee('Mega Gadget Launch Sale Live!');

        $this->getJson('/portal/check-coupon?code=WELCOME10&subtotal=2000')
            ->assertOk()
            ->assertJson(['valid' => true, 'discount' => 200.0]);

        $this->getJson('/portal/check-coupon?code=FESTIVE200&subtotal=2000')
            ->assertOk()
            ->assertJson(['valid' => true, 'discount' => 200.0]);
    }

    public function test_product_details_star_reviews_delivery_tracking_and_admin_ui(): void
    {
        $admin = $this->createUser('admin');
        $portalUser = $this->createUser('user');
        $biz = BusinessProfile::firstOrCreate(
            ['id' => $admin->business_id ?: 1],
            ['business_name' => 'BizPilot Gadgets', 'currency' => 'INR', 'currency_symbol' => '₹', 'default_tax_rate' => 18]
        );
        \App\Services\DefaultCatalogService::applyStorefrontCatalogAndOffers($biz->id, $admin->id);
        $product = Product::where('sku', 'BP-1001')->firstOrFail();

        // 1. Storefront renders Warranty badges, Brand & Product Spec Modal payload
        $this->get('/portal')
            ->assertOk()
            ->assertSee('12M Warranty')
            ->assertSee('ProSound Audio')
            ->assertSee('42dB Active Noise Cancellation')
            ->assertSee('Customer Ratings');

        // 2. Customer places order via Portal
        $this->actingAs($portalUser)->post('/portal/order', [
            'from_user_panel' => 1,
            'name' => $portalUser->name,
            'email' => $portalUser->email,
            'phone' => '9876500011',
            'quantities' => [$product->id => 1],
        ])->assertRedirect();

        $sale = \App\Models\Sale::latest('id')->firstOrFail();
        $invoice = \App\Models\Invoice::where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame('placed', $sale->fulfillment_status);

        // 3. Verified Buyer posts 5-star review on purchased product
        $this->actingAs($portalUser)->post("/user/products/{$product->id}/reviews", [
            'rating' => 5,
            'title' => 'Crystal Clear ANC!',
            'comment' => 'Battery lasts easily 40 hours and super fast USB-C charging.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('product_reviews', [
            'product_id' => $product->id,
            'user_id' => $portalUser->id,
            'rating' => 5,
            'is_verified_purchase' => true,
        ]);

        // Review aggregate shows up on both /user/shop and /portal
        $this->actingAs($portalUser)->get('/user/shop')
            ->assertOk()
            ->assertSee('Crystal Clear ANC!')
            ->assertSee('5 (1)');

        // 4. Admin updates delivery tracking (Shipped with BlueDart + AWB) & sees redesigned Dashboard / Admin UI
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ready to Pack')
            ->assertSee('Shipped / In Transit');

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Promo Coupons')
            ->assertSee('Settings');

        $this->actingAs($admin)->patch("/sales/{$sale->id}/tracking", [
            'fulfillment_status' => 'shipped',
            'courier_name' => 'BlueDart Express',
            'tracking_number' => 'BD-99887766',
            'estimated_delivery_date' => now()->addDays(2)->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('shipped', $sale->fulfillment_status);
        $this->assertSame('BlueDart Express', $sale->courier_name);
        $this->assertNotNull($sale->shipped_at);

        // 5. Tracking timeline renders on /user/orders, /portal/lookup & /portal/history
        $this->actingAs($portalUser)->get('/user/orders')
            ->assertOk()
            ->assertSee('BlueDart Express')
            ->assertSee('BD-99887766')
            ->assertSee('Order Placed')
            ->assertSee('Delivered');

        $this->get('/portal/lookup?invoice_number='.urlencode($invoice->invoice_number).'&email='.urlencode($portalUser->email))
            ->assertOk()
            ->assertSee('BlueDart Express')
            ->assertSee('BD-99887766');

        $this->get('/portal/history?email='.urlencode($portalUser->email))
            ->assertOk()
            ->assertSee('BD-99887766');

        // 6. Download Center serves real PDF Statement & CSV instead of raw JSON code
        $this->actingAs($portalUser)->get('/user/downloads')
            ->assertOk()
            ->assertSee('Account Statement (PDF)')
            ->assertSee('Export Orders (Excel / CSV)');

        $stmtPdf = $this->actingAs($portalUser)->get('/user/downloads/statement-pdf');
        $stmtPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $stmtPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $stmtPdf->getContent());

        $csvRes = $this->actingAs($portalUser)->get('/user/downloads/orders-csv');
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $this->assertStringContainsString($invoice->invoice_number, $csvRes->streamedContent());
    }
}
