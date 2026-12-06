<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AutomationRule;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Expense;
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

    public function test_ai_assistant_nl_commands_and_specialized_agents(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // NL Command: Create Customer
        $res = $this->postJson('/ai-assistant/send', [
            'agent_type' => 'assistant',
            'message' => 'create customer Nova Robotics email ops@novarobotics.io phone 555-0199 segment enterprise',
        ]);
        $res->assertOk();
        $this->assertDatabaseHas('customers', ['name' => 'Nova Robotics', 'email' => 'ops@novarobotics.io', 'segment' => 'enterprise']);

        // NL Command: Record Expense
        $res2 = $this->postJson('/ai-assistant/send', [
            'agent_type' => 'finance',
            'message' => 'record expense 320 for Cloud Backup category software',
        ]);
        $res2->assertOk();
        $this->assertDatabaseHas('expenses', ['title' => 'Cloud Backup', 'category' => 'software']);

        // Specialized AI Agents hub
        $this->get('/ai-agents')->assertOk()->assertSee('Sales AI Agent')->assertSee('Finance AI Agent')->assertSee('CRM AI Agent');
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

        $this->actingAs($admin);

        foreach ([
            '/dashboard',
            '/business-profile',
            '/customers',
            '/customers/create',
            "/customers/{$customer->id}",
            "/customers/{$customer->id}/edit",
            '/products',
            '/products/create',
            "/products/{$product->id}/edit",
            '/sales',
            '/sales/create',
            '/invoices',
            '/invoices/create',
            '/finance',
            '/ai-assistant',
            '/ai-agents',
            '/reports',
            '/data-transfer',
            '/automations',
            '/admin',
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
}
