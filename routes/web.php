<?php

use App\Http\Controllers\AdminCenterController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTransferController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserPanelController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isPortalUser()
        ? redirect()->route('user.dashboard')
        : redirect()->route('dashboard');
});

// User / Client Self-Service Portal (Storefront, Order Placement, History, Coupons & Support)
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::get('/check-coupon', [PortalController::class, 'checkCoupon'])->name('check-coupon');
    Route::post('/order', [PortalController::class, 'placeOrder'])->name('order');
    Route::get('/lookup', [PortalController::class, 'lookup'])->name('lookup');
    Route::get('/history', [PortalController::class, 'history'])->name('history');
    Route::post('/support', [PortalController::class, 'submitTicket'])->name('support');
    Route::get('/invoice/{invoice}/pdf', [PortalController::class, 'downloadPdf'])->name('invoice.pdf');
});

Route::middleware('guest')->group(function () {
    // Admin & Team Operations Auth
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

    // Separate User / Customer Auth
    Route::get('/user/login', [AuthController::class, 'showUserLogin'])->name('user.login');
    Route::post('/user/login', [AuthController::class, 'userLogin'])->name('user.login.submit');
    Route::get('/user/register', [AuthController::class, 'showUserRegister'])->name('user.register');
    Route::post('/user/register', [AuthController::class, 'userRegister'])->name('user.register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Dedicated Customer / End-User Panel (Completely Separate from Admin Workspace)
Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserPanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/shop', [UserPanelController::class, 'shop'])->name('shop');
    Route::get('/orders', [UserPanelController::class, 'orders'])->name('orders');
    Route::get('/tickets', [UserPanelController::class, 'tickets'])->name('tickets');
    Route::post('/tickets', [UserPanelController::class, 'storeTicket'])->name('tickets.store');
    Route::get('/profile', [UserPanelController::class, 'profile'])->name('profile');
    Route::put('/profile', [UserPanelController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/email', [UserPanelController::class, 'updateEmail'])->name('profile.email');
    Route::put('/profile/password', [UserPanelController::class, 'updatePassword'])->name('profile.password');
});

Route::middleware(['auth', 'role:admin,manager,staff'])->group(function () {
    // Dashboard & Global Search
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SearchController::class, 'global'])->name('search.global');

    // User Self-Service Profile, Email, Password & Personal Activity Export
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/email', [ProfileController::class, 'updateEmail'])->name('profile.email');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/export-activity', [ProfileController::class, 'exportActivity'])->name('profile.export-activity');

    // My Tasks & Follow-Ups
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Quotations & Estimates (Convertible to Sale + Invoice)
    Route::resource('quotations', QuotationController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.update-status');
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('quotations.convert');

    // Customers (Module 3)
    Route::resource('customers', CustomerController::class);

    // Inventory & Stock (Module 6)
    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('/products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');

    // Sales Management (Module 4)
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.update-status');
    Route::post('/sales/{sale}/generate-invoice', [SaleController::class, 'generateInvoice'])->name('sales.generate-invoice');

    // Smart Billing & PDF Invoices (Module 5)
    Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::patch('/invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoices.update-status');

    // Finance & Payments (Module 7)
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/finance/payments', [FinanceController::class, 'storePayment'])->name('finance.payments.store');
    Route::post('/finance/expenses', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store');

    // AI Assistant & Specialized AI Agents (Modules 8 & 9)
    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai.assistant');
    Route::get('/ai-assistant/new', [AiAssistantController::class, 'newConversation'])->name('ai.new');
    Route::post('/ai-assistant/send', [AiAssistantController::class, 'send'])->name('ai.send');
    Route::get('/ai-agents', [AiAssistantController::class, 'agents'])->name('ai.agents');

    // Reports & Analytics (Module 11)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportFinancialSummary'])->name('reports.export');

    // Excel / CSV Import & Export (Module 12)
    Route::get('/data-transfer', [DataTransferController::class, 'index'])->name('data-transfer.index');
    Route::get('/data-transfer/export/{entity}', [DataTransferController::class, 'export'])->name('data-transfer.export');
    Route::get('/data-transfer/template/{entity}', [DataTransferController::class, 'downloadTemplate'])->name('data-transfer.template');
    Route::post('/data-transfer/import', [DataTransferController::class, 'import'])->name('data-transfer.import');

    // Automated Business Tasks (Module 13)
    Route::get('/automations', [AutomationController::class, 'index'])->name('automations.index');
    Route::post('/automations/{rule}/run', [AutomationController::class, 'runSingle'])->name('automations.run-single');
    Route::post('/automations/run-all', [AutomationController::class, 'runAll'])->name('automations.run-all');

    // Manager & Admin privileged actions
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/business-profile', [DashboardController::class, 'businessProfile'])->name('business.profile');
        Route::put('/business-profile', [DashboardController::class, 'updateBusinessProfile'])->name('business.profile.update');
        Route::delete('/finance/expenses/{expense}', [FinanceController::class, 'destroyExpense'])->name('finance.expenses.destroy');
        Route::post('/automations', [AutomationController::class, 'store'])->name('automations.store');
        Route::patch('/automations/{rule}/toggle', [AutomationController::class, 'toggle'])->name('automations.toggle');
        Route::delete('/automations/{rule}', [AutomationController::class, 'destroy'])->name('automations.destroy');

        // Promo Coupons, Announcements & Support Ticket Desk
        Route::get('/admin/coupons', [AdminCenterController::class, 'coupons'])->name('admin.coupons');
        Route::post('/admin/coupons', [AdminCenterController::class, 'storeCoupon'])->name('admin.coupons.store');
        Route::patch('/admin/coupons/{coupon}/toggle', [AdminCenterController::class, 'toggleCoupon'])->name('admin.coupons.toggle');
        Route::delete('/admin/coupons/{coupon}', [AdminCenterController::class, 'destroyCoupon'])->name('admin.coupons.destroy');

        Route::get('/admin/announcements', [AdminCenterController::class, 'announcements'])->name('admin.announcements');
        Route::post('/admin/announcements', [AdminCenterController::class, 'storeAnnouncement'])->name('admin.announcements.store');
        Route::patch('/admin/announcements/{announcement}/toggle', [AdminCenterController::class, 'toggleAnnouncement'])->name('admin.announcements.toggle');
        Route::delete('/admin/announcements/{announcement}', [AdminCenterController::class, 'destroyAnnouncement'])->name('admin.announcements.destroy');

        Route::get('/admin/tickets', [AdminCenterController::class, 'tickets'])->name('admin.tickets');
        Route::patch('/admin/tickets/{ticket}/reply', [AdminCenterController::class, 'replyTicket'])->name('admin.tickets.reply');
    });

    // Admin Management (Module 14)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('/audit-logs/export', [AdminCenterController::class, 'exportAuditLogs'])->name('logs.export');
        Route::post('/clear-cache', [AdminCenterController::class, 'clearSystemCache'])->name('clear-cache');
    });
});
