<?php

use App\Http\Controllers\AdminCenterController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOpsController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTransferController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPaymentController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserEngagementController;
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

// Public Customer Payment Link (UPI QR, Tax Invoice PDF & Payment Confirmation)
Route::prefix('pay')->name('pay.')->group(function () {
    Route::get('/{token}', [PublicPaymentController::class, 'show'])->name('show');
    Route::get('/{token}/pdf', [PublicPaymentController::class, 'pdf'])->name('pdf');
    Route::post('/{token}/confirm', [PublicPaymentController::class, 'confirmUpiPayment'])->name('confirm');
});

Route::middleware('guest')->group(function () {
    // Admin & Team Operations Auth
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:15,1')->name('register.submit');

    // Separate User / Customer Auth
    Route::get('/user/login', [AuthController::class, 'showUserLogin'])->name('user.login');
    Route::post('/user/login', [AuthController::class, 'userLogin'])->middleware('throttle:20,1')->name('user.login.submit');
    Route::get('/user/register', [AuthController::class, 'showUserRegister'])->name('user.register');
    Route::post('/user/register', [AuthController::class, 'userRegister'])->middleware('throttle:15,1')->name('user.register.submit');

    // Forgot & Reset Password (Both Operations & Portal Users)
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:15,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/locale/{lang}', function (string $lang, \Illuminate\Http\Request $request) {
    if (in_array($lang, ['en', 'hi', 'es'], true)) {
        $request->session()->put('bp_locale', $lang);
        if (auth()->check()) {
            auth()->user()->update(['preferred_language' => $lang]);
        }
    }

    return back();
})->name('locale.switch');

// Dedicated Customer / End-User Panel (Completely Isolated from Admin Workspace)
Route::middleware(['auth', 'role:user'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserPanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/shop', [UserPanelController::class, 'shop'])->name('shop');
    Route::post('/favorites/{product}', [UserPanelController::class, 'toggleFavorite'])->name('favorites.toggle');
    Route::post('/products/{product}/reviews', [UserPanelController::class, 'storeProductReview'])->name('products.review');
    Route::get('/orders', [UserPanelController::class, 'orders'])->name('orders');

    // Support Tickets & Conversation Threads
    Route::get('/tickets', [UserEngagementController::class, 'tickets'])->name('tickets');
    Route::post('/tickets', [UserEngagementController::class, 'storeTicket'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [UserEngagementController::class, 'showTicket'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [UserEngagementController::class, 'replyTicket'])->name('tickets.reply');
    Route::patch('/tickets/{ticket}/status', [UserEngagementController::class, 'toggleTicketStatus'])->name('tickets.toggle-status');
    Route::post('/tickets/{ticket}/rate', [UserEngagementController::class, 'rateTicket'])->name('tickets.rate');

    // Inquiries, Feedback, History, Notifications, Changelog, Help, Downloads & Search
    Route::get('/inquiries', [UserEngagementController::class, 'inquiries'])->name('inquiries');
    Route::post('/inquiries', [UserEngagementController::class, 'storeInquiry'])->name('inquiries.store');
    Route::post('/inquiries/{inquiry}/followup', [UserEngagementController::class, 'followUpInquiry'])->name('inquiries.followup');

    Route::get('/feedback', [UserEngagementController::class, 'feedback'])->name('feedback');
    Route::post('/feedback', [UserEngagementController::class, 'storeFeedback'])->name('feedback.store');

    Route::get('/activity', [UserPanelController::class, 'activity'])->name('activity');
    Route::get('/activity/export', [UserPanelController::class, 'exportActivity'])->name('activity.export');

    Route::get('/notifications', [UserPanelController::class, 'notifications'])->name('notifications');
    Route::patch('/notifications/{notification}/read', [UserPanelController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [UserPanelController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    Route::get('/whats-new', [UserEngagementController::class, 'whatsNew'])->name('whats-new');
    Route::get('/help', [UserEngagementController::class, 'helpCenter'])->name('help');
    Route::get('/downloads', [UserEngagementController::class, 'downloads'])->name('downloads');
    Route::get('/downloads/statement-pdf', [UserPanelController::class, 'downloadStatementPdf'])->name('downloads.statement-pdf');
    Route::get('/downloads/orders-csv', [UserPanelController::class, 'exportOrdersCsv'])->name('downloads.orders-csv');
    Route::get('/search', [UserEngagementController::class, 'search'])->name('search');

    // Profile, Sessions, Verification, Privacy & Account Deletion
    Route::get('/profile', [UserPanelController::class, 'profile'])->name('profile');
    Route::put('/profile', [UserPanelController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/email', [UserPanelController::class, 'updateEmail'])->name('profile.email');
    Route::put('/profile/password', [UserPanelController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/verify', [UserPanelController::class, 'verifyAccount'])->name('profile.verify');
    Route::post('/profile/logout-all', [UserPanelController::class, 'logoutAllDevices'])->name('profile.logout-all');
    Route::get('/profile/export-data', [UserPanelController::class, 'exportPersonalData'])->name('profile.export-data');

    Route::get('/settings', [UserPanelController::class, 'settings'])->name('settings');
    Route::put('/settings', [UserPanelController::class, 'updateSettings'])->name('settings.update');
    Route::post('/privacy/request-deletion', [UserPanelController::class, 'requestDeletion'])->name('privacy.request-deletion');
    Route::post('/privacy/cancel-deletion/{deletionRequest}', [UserPanelController::class, 'cancelDeletionRequest'])->name('privacy.cancel-deletion');
    Route::post('/privacy/deactivate', [UserPanelController::class, 'deactivateAccount'])->name('privacy.deactivate');
});

Route::middleware(['auth', 'role:admin,manager,staff'])->group(function () {
    // Dashboard & Universal Search
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/staff/dashboard', [DashboardController::class, 'staffDashboard'])->name('staff.dashboard');
    Route::get('/search', [SearchController::class, 'global'])->name('search.global');
    Route::get('/search/results', [SearchController::class, 'results'])->name('search.results');

    // Team Self-Service Profile, Email, Password & Personal Activity Export
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/email', [ProfileController::class, 'updateEmail'])->name('profile.email');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/export-activity', [ProfileController::class, 'exportActivity'])->name('profile.export-activity');

    // Tasks & Follow-Ups
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Staff Assigned Tickets & Inquiries Workspace (Admin/Manager use /admin/tickets & /admin/inquiries)
    Route::get('/staff/tickets', [AdminCenterController::class, 'tickets'])->name('staff.tickets');
    Route::get('/staff/tickets/{ticket}', [AdminCenterController::class, 'showTicket'])->name('staff.tickets.show');
    Route::patch('/staff/tickets/{ticket}/reply', [AdminCenterController::class, 'replyTicket'])->name('staff.tickets.reply');
    Route::get('/staff/inquiries', [AdminOpsController::class, 'inquiries'])->name('staff.inquiries');
    Route::patch('/staff/inquiries/{inquiry}', [AdminOpsController::class, 'updateInquiry'])->name('staff.inquiries.update');

    // Quotations & Estimates (Convertible to Sale + Invoice)
    Route::resource('quotations', QuotationController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.update-status');
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('quotations.convert');

    // Customers (Module 3)
    Route::get('/customers/{customer}/statement-pdf', [CustomerController::class, 'downloadStatementPdf'])->name('customers.statement-pdf');
    Route::resource('customers', CustomerController::class);

    // Inventory & Stock (Module 6)
    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('/products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');

    // Sales Management (Module 4)
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.update-status');
    Route::patch('/sales/{sale}/tracking', [SaleController::class, 'updateTracking'])->name('sales.update-tracking');
    Route::post('/sales/{sale}/generate-invoice', [SaleController::class, 'generateInvoice'])->name('sales.generate-invoice');

    // Smart Billing & PDF Invoices (Module 5)
    Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/send-email', [InvoiceController::class, 'sendEmail'])->name('invoices.send-email');
    Route::patch('/invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoices.update-status');

    // Finance & Payments (Module 7 & 9: Income, Expenses & Payments)
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/finance/payments', [FinanceController::class, 'storePayment'])->name('finance.payments.store');
    Route::post('/finance/expenses', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store');
    Route::post('/finance/incomes', [FinanceController::class, 'storeIncome'])->name('finance.incomes.store');

    // Suppliers & Purchase Management
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/purchases/{purchase}/status', [PurchaseController::class, 'updateStatus'])->name('purchases.update-status');
    Route::post('/suppliers', [PurchaseController::class, 'storeSupplier'])->name('suppliers.store');
    Route::delete('/suppliers/{supplier}', [PurchaseController::class, 'destroySupplier'])->name('suppliers.destroy');

    // Notifications Center
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Multi-Business Switcher & Management
    Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::post('/businesses/{business}/switch', [BusinessController::class, 'switch'])->name('businesses.switch');

    // AI Assistant, Specialized AI Agents (Sales, Finance, CRM, Inventory), Data Entry & Analysis
    Route::get('/ai-assistant', [AiAssistantController::class, 'index'])->name('ai.assistant');
    Route::get('/ai-assistant/new', [AiAssistantController::class, 'newConversation'])->name('ai.new');
    Route::post('/ai-assistant/send', [AiAssistantController::class, 'send'])->name('ai.send');
    Route::post('/ai-assistant/confirm/{message}', [AiAssistantController::class, 'confirmAction'])->name('ai.confirm');
    Route::post('/ai-assistant/cancel/{message}', [AiAssistantController::class, 'cancelAction'])->name('ai.cancel');
    Route::get('/ai-agents', [AiAssistantController::class, 'agents'])->name('ai.agents');
    Route::get('/ai-data-entry', [AiAssistantController::class, 'dataEntry'])->name('ai.data-entry');
    Route::post('/ai-data-entry/parse', [AiAssistantController::class, 'parseDataEntry'])->name('ai.data-entry.parse');
    Route::post('/ai-data-entry/commit', [AiAssistantController::class, 'commitDataEntry'])->name('ai.data-entry.commit');

    // Reports & Analytics (Module 11)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportFinancialSummary'])->name('reports.export');
    Route::get('/reports/gst-export', [ReportController::class, 'exportGstr'])->name('reports.gst-export');
    Route::post('/reports/overdue-reminders', [ReportController::class, 'sendBulkOverdueReminders'])->name('reports.overdue-reminders');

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
        Route::delete('/finance/incomes/{income}', [FinanceController::class, 'destroyIncome'])->name('finance.incomes.destroy');
        Route::post('/automations', [AutomationController::class, 'store'])->name('automations.store');
        Route::patch('/automations/{rule}/toggle', [AutomationController::class, 'toggle'])->name('automations.toggle');
        Route::delete('/automations/{rule}', [AutomationController::class, 'destroy'])->name('automations.destroy');

        // Promo Coupons, Announcements, Support Desk, Inquiries, Feedback & Content CMS
        Route::get('/admin/tickets', [AdminCenterController::class, 'tickets'])->name('admin.tickets');
        Route::get('/admin/tickets/{ticket}', [AdminCenterController::class, 'showTicket'])->name('admin.tickets.show');
        Route::patch('/admin/tickets/{ticket}/reply', [AdminCenterController::class, 'replyTicket'])->name('admin.tickets.reply');
        Route::post('/admin/tickets/{ticket}/escalate', [AdminCenterController::class, 'escalateTicket'])->name('admin.tickets.escalate');
        Route::get('/admin/inquiries', [AdminOpsController::class, 'inquiries'])->name('admin.inquiries');
        Route::patch('/admin/inquiries/{inquiry}', [AdminOpsController::class, 'updateInquiry'])->name('admin.inquiries.update');
        Route::post('/admin/inquiries/{inquiry}/convert', [AdminOpsController::class, 'convertInquiryToCustomer'])->name('admin.inquiries.convert');
        Route::get('/admin/inquiries/export', [AdminOpsController::class, 'exportInquiries'])->name('admin.inquiries.export');

        Route::get('/admin/feedback', [AdminOpsController::class, 'feedback'])->name('admin.feedback');
        Route::patch('/admin/feedback/{feedback}', [AdminOpsController::class, 'updateFeedback'])->name('admin.feedback.update');
        Route::post('/admin/feedback/{feedback}/convert-task', [AdminOpsController::class, 'convertFeedbackToTask'])->name('admin.feedback.convert-task');

        Route::get('/admin/content', [AdminOpsController::class, 'contentIndex'])->name('admin.content');
        Route::post('/admin/content', [AdminOpsController::class, 'storeContent'])->name('admin.content.store');
        Route::patch('/admin/content/{helpContent}/toggle', [AdminOpsController::class, 'toggleContent'])->name('admin.content.toggle');
        Route::delete('/admin/content/{helpContent}', [AdminOpsController::class, 'destroyContent'])->name('admin.content.destroy');

        Route::get('/admin/coupons', [AdminCenterController::class, 'coupons'])->name('admin.coupons');
        Route::post('/admin/coupons', [AdminCenterController::class, 'storeCoupon'])->name('admin.coupons.store');
        Route::patch('/admin/coupons/{coupon}/toggle', [AdminCenterController::class, 'toggleCoupon'])->name('admin.coupons.toggle');
        Route::delete('/admin/coupons/{coupon}', [AdminCenterController::class, 'destroyCoupon'])->name('admin.coupons.destroy');

        Route::get('/admin/announcements', [AdminCenterController::class, 'announcements'])->name('admin.announcements');
        Route::post('/admin/announcements', [AdminCenterController::class, 'storeAnnouncement'])->name('admin.announcements.store');
        Route::patch('/admin/announcements/{announcement}/toggle', [AdminCenterController::class, 'toggleAnnouncement'])->name('admin.announcements.toggle');
        Route::delete('/admin/announcements/{announcement}', [AdminCenterController::class, 'destroyAnnouncement'])->name('admin.announcements.destroy');
    });

    // Admin Management (Module 14)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/users/export', [AdminController::class, 'exportUsersCsv'])->name('users.export');
        Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::patch('/users/{user}/verify', [AdminController::class, 'toggleVerifyUser'])->name('users.verify');
        Route::patch('/users/{user}/suspend', [AdminController::class, 'toggleSuspendUser'])->name('users.suspend');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

        Route::get('/deletions', [AdminOpsController::class, 'deletionRequests'])->name('deletions');
        Route::patch('/deletions/{deletionRequest}', [AdminOpsController::class, 'reviewDeletionRequest'])->name('deletions.review');
        Route::get('/audit-logs', [AdminOpsController::class, 'auditLogs'])->name('audit-logs');
        Route::get('/audit-logs/export', [AdminCenterController::class, 'exportAuditLogs'])->name('logs.export');
        Route::get('/settings', [AdminOpsController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminOpsController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/test-email', [AdminOpsController::class, 'sendTestEmail'])->name('settings.test-email');
        Route::post('/settings/test-whatsapp', [AdminOpsController::class, 'sendTestWhatsApp'])->name('settings.test-whatsapp');
        Route::post('/settings/whatsapp-off', [AdminOpsController::class, 'disableAutoWhatsApp'])->name('settings.whatsapp-off');
        Route::post('/settings/test-ai', [AdminOpsController::class, 'testAiConnection'])->name('settings.test-ai');
        Route::post('/backups', [AdminOpsController::class, 'createBackup'])->name('backups.create');
        Route::get('/backups/{filename}', [AdminOpsController::class, 'downloadBackup'])->name('backups.download');
        Route::post('/clear-cache', [AdminCenterController::class, 'clearSystemCache'])->name('clear-cache');
    });

    // Super Admin Panel & Role/Permission Matrix
    Route::middleware('super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/', [SuperAdminController::class, 'index'])->name('index');
        Route::post('/businesses', [SuperAdminController::class, 'storeBusiness'])->name('businesses.store');
        Route::patch('/businesses/{business}/toggle', [SuperAdminController::class, 'toggleBusinessStatus'])->name('businesses.toggle');
        Route::post('/businesses/{business}/switch', [SuperAdminController::class, 'switchToBusiness'])->name('businesses.switch');
        Route::post('/roles', [SuperAdminController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}/permissions', [SuperAdminController::class, 'updateRolePermissions'])->name('roles.permissions');
    });
});
