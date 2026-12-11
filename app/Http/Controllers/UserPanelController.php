<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletionRequest;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\HelpContent;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\LoginHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SupportTicket;
use App\Models\UserFavorite;
use App\Services\PdfInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserPanelController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $ordersCount = $customer ? Sale::where('customer_id', $customer->id)->where('status', '!=', 'cancelled')->count() : 0;
        $totalSpent = $customer ? (float) Sale::where('customer_id', $customer->id)->where('status', '!=', 'cancelled')->sum('total_amount') : 0.0;
        $pendingDue = $customer
            ? (float) Invoice::where('customer_id', $customer->id)->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum(DB::raw('total_amount - paid_amount'))
            : 0.0;

        $recentInvoices = $customer
            ? Invoice::with('sale')->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->limit(5)->get()
            : collect();

        $tickets = Schema::hasTable('support_tickets')
            ? SupportTicket::where('customer_email', $user->email)->latest()->limit(5)->get()
            : collect();

        $openTicketsCount = Schema::hasTable('support_tickets')
            ? SupportTicket::where('customer_email', $user->email)->whereIn('status', ['open', 'in_progress', 'waiting_for_user'])->count()
            : 0;

        $inquiriesCount = Schema::hasTable('inquiries')
            ? Inquiry::withoutGlobalScope('business')->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->count()
            : 0;

        $announcements = Schema::hasTable('announcements')
            ? Announcement::where('is_active', true)->whereIn('target', ['portal', 'both'])->latest()->limit(3)->get()
            : collect();

        $activeCoupons = Schema::hasTable('coupons')
            ? Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
                ->latest()->limit(4)->get()
            : collect();

        $latestChangelog = Schema::hasTable('help_contents')
            ? HelpContent::withoutGlobalScope('business')->where('type', 'changelog')->where('is_published', true)->latest('published_at')->limit(2)->get()
            : collect();

        $favoritesCount = Schema::hasTable('user_favorites')
            ? UserFavorite::where('user_id', $user->id)->count()
            : 0;

        return view('user_panel.dashboard', compact(
            'user',
            'profile',
            'customer',
            'ordersCount',
            'totalSpent',
            'pendingDue',
            'recentInvoices',
            'tickets',
            'openTicketsCount',
            'inquiriesCount',
            'announcements',
            'activeCoupons',
            'latestChangelog',
            'favoritesCount'
        ));
    }

    public function shop(Request $request): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $favoriteIds = Schema::hasTable('user_favorites')
            ? UserFavorite::where('user_id', $user->id)->pluck('product_id')->all()
            : [];

        $query = Product::where('status', 'active')->where('stock_quantity', '>', 0);
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }
        if ($cat = $request->query('category')) {
            $query->where('category', $cat);
        }
        if ($request->boolean('favorites_only')) {
            $query->whereIn('id', $favoriteIds ?: [0]);
        }

        if (Schema::hasTable('product_reviews')) {
            $query->with(['approvedReviews' => fn ($q) => $q->limit(8)])
                ->withCount(['reviews as approved_reviews_count' => fn ($q) => $q->where('is_approved', true)])
                ->withAvg(['reviews as approved_rating_avg' => fn ($q) => $q->where('is_approved', true)], 'rating');
        }

        $products = $query->orderBy('name')->get();
        $categories = Product::where('status', 'active')->select('category')->distinct()->orderBy('category')->pluck('category');

        $activeCoupons = Schema::hasTable('coupons')
            ? Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
                ->latest()->limit(4)->get()
            : collect();

        return view('user_panel.shop', compact('user', 'profile', 'customer', 'products', 'categories', 'activeCoupons', 'favoriteIds'));
    }

    public function toggleFavorite(Product $product): RedirectResponse
    {
        $userId = auth()->id();
        $existing = UserFavorite::where('user_id', $userId)->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
            $msg = "Removed {$product->name} from Saved Items.";
        } else {
            UserFavorite::create(['user_id' => $userId, 'product_id' => $product->id]);
            $msg = "Saved {$product->name} to your Favorites.";
        }

        return back()->with('success', $msg);
    }

    public function storeProductReview(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:140'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();

        $verifiedPurchase = false;
        if ($customer) {
            $verifiedPurchase = SaleItem::where('product_id', $product->id)
                ->whereHas('sale', fn ($q) => $q->where('customer_id', $customer->id)->where('status', '!=', 'cancelled'))
                ->exists();
        }

        ProductReview::updateOrCreate(
            [
                'product_id' => $product->id,
                'user_id' => $user->id,
            ],
            [
                'business_id' => $product->business_id,
                'customer_id' => $customer?->id,
                'reviewer_name' => $user->name,
                'rating' => (int) $data['rating'],
                'title' => $data['title'] ?? null,
                'comment' => $data['comment'] ?? null,
                'is_verified_purchase' => $verifiedPurchase,
                'is_approved' => true,
            ]
        );

        ActivityLog::record('portal', 'product_reviewed', "{$user->email} rated {$product->name} ({$data['rating']}/5).");

        return back()->with('success', "Thank you! Your {$data['rating']}-star review for {$product->name} has been published.");
    }

    public function orders(): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $customer = Customer::where('email', $user->email)->first();

        $invoices = $customer
            ? Invoice::with(['sale', 'items.product'])->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->paginate(10)
            : collect();

        $userReviewProductIds = Schema::hasTable('product_reviews')
            ? ProductReview::where('user_id', $user->id)->pluck('rating', 'product_id')->all()
            : [];

        return view('user_panel.orders', compact('user', 'profile', 'customer', 'invoices', 'userReviewProductIds'));
    }

    public function profile(): View
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();
        $sessions = $this->activeSessionsForUser($user->id);
        $loginHistory = Schema::hasTable('login_histories')
            ? LoginHistory::where('user_id', $user->id)->latest('created_at')->limit(12)->get()
            : collect();
        $deletionRequest = Schema::hasTable('account_deletion_requests')
            ? AccountDeletionRequest::where('user_id', $user->id)->latest()->first()
            : null;

        return view('user_panel.profile', compact('user', 'customer', 'sessions', 'loginHistory', 'deletionRequest'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'avatar_color' => ['required', 'string', 'max:20'],
            'avatar_preset' => ['nullable', 'string', 'max:40'],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $avatarPath = $user->avatar_path;

        if ($request->hasFile('avatar_file')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            if ($avatarPath && ! str_starts_with($avatarPath, 'preset:') && File::exists(public_path($avatarPath))) {
                File::delete(public_path($avatarPath));
            }
            $file = $request->file('avatar_file');
            $filename = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $avatarPath = 'uploads/avatars/'.$filename;
        } elseif (! empty($data['avatar_preset'])) {
            $allowed = ['preset:rocket', 'preset:briefcase', 'preset:crown', 'preset:fox', 'preset:owl', 'preset:star', 'preset:gem', 'preset:spark'];
            if (in_array($data['avatar_preset'], $allowed, true)) {
                $avatarPath = $data['avatar_preset'];
            } elseif ($data['avatar_preset'] === 'initials') {
                $avatarPath = null;
            }
        }

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'avatar_color' => $data['avatar_color'],
            'avatar_path' => $avatarPath,
        ]);

        if ($customer = Customer::where('email', $user->email)->first()) {
            $customer->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? $customer->phone,
                'city' => $data['city'] ?? $customer->city,
                'address' => $data['address'] ?? $customer->address,
            ]);
        }

        ActivityLog::record('user_portal', 'profile_updated', 'User updated personal profile & avatar.');

        return back()->with('success', 'Your profile & avatar have been updated!');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $oldEmail = $user->email;
        $newEmail = trim($data['email']);

        DB::transaction(function () use ($user, $oldEmail, $newEmail) {
            $user->update(['email' => $newEmail]);

            if ($oldEmail !== $newEmail) {
                if (! Customer::where('email', $newEmail)->exists()) {
                    Customer::where('email', $oldEmail)->update(['email' => $newEmail]);
                }
                if (Schema::hasTable('support_tickets')) {
                    SupportTicket::where('customer_email', $oldEmail)->update(['customer_email' => $newEmail]);
                }
                if (Schema::hasTable('inquiries')) {
                    Inquiry::where('email', $oldEmail)->update(['email' => $newEmail]);
                }
            }
        });

        ActivityLog::record('user_portal', 'email_changed', "User changed email from {$oldEmail} to {$newEmail}.");

        return back()->with('success', "Your login email has been updated to {$newEmail}.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        LoginHistory::record($user, $user->email, 'password_changed', true, $request);
        ActivityLog::record('user_portal', 'password_changed', 'User changed account password.');

        return back()->with('success', 'Your password has been updated securely.');
    }

    public function verifyAccount(): RedirectResponse
    {
        $user = auth()->user();
        $user->update([
            'is_verified' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        ActivityLog::record('user_portal', 'account_verified', 'User completed email/account verification.');

        return back()->with('success', 'Your account is now marked as Verified.');
    }

    public function logoutAllDevices(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $currentId = $request->session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentId)
                ->delete();
        }

        LoginHistory::record($user, $user->email, 'session_revoked', true, $request);
        ActivityLog::record('user_portal', 'sessions_revoked', 'Signed out all other active devices.');

        return back()->with('success', 'All other active device sessions have been terminated.');
    }

    public function exportPersonalData(): Response
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'status' => $user->status,
                'is_verified' => $user->is_verified,
                'preferred_language' => $user->preferred_language,
                'preferred_theme' => $user->preferred_theme,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'customer_profile' => $customer?->only(['name', 'company', 'gstin', 'email', 'phone', 'address', 'city', 'state', 'country', 'segment']),
            'orders' => $customer ? Sale::where('customer_id', $customer->id)->get(['sale_number', 'sale_date', 'status', 'total_amount']) : [],
            'invoices' => $customer ? Invoice::where('customer_id', $customer->id)->get(['invoice_number', 'issue_date', 'due_date', 'status', 'total_amount', 'paid_amount']) : [],
            'payments' => $customer ? Payment::where('customer_id', $customer->id)->get(['payment_number', 'payment_date', 'payment_method', 'amount', 'status']) : [],
            'support_tickets' => SupportTicket::where('customer_email', $user->email)->get(['ticket_number', 'subject', 'category', 'priority', 'status', 'created_at']),
            'inquiries' => Inquiry::withoutGlobalScope('business')->where('user_id', $user->id)->get(['inquiry_number', 'category', 'subject', 'status', 'created_at']),
            'feedback' => Feedback::withoutGlobalScope('business')->where('user_id', $user->id)->get(['category', 'rating', 'subject', 'status', 'created_at']),
            'login_history' => LoginHistory::where('user_id', $user->id)->latest('created_at')->limit(50)->get(['event', 'ip_address', 'device_label', 'succeeded', 'created_at']),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ActivityLog::record('user_portal', 'personal_data_exported', 'User downloaded personal data export.');

        return response($json ?: '{}', 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="bizpilot_personal_data_user_'.$user->id.'.json"',
        ]);
    }

    public function downloadStatementPdf(PdfInvoiceService $pdfService): Response
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first() ?? new Customer([
            'id' => 0,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);

        $pdfBinary = $pdfService->generateCustomerStatementPdf($customer);
        ActivityLog::record('user_portal', 'statement_pdf_downloaded', 'User downloaded account statement PDF.');

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="account_statement_user_'.$user->id.'.pdf"',
            'Content-Length' => strlen($pdfBinary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function exportOrdersCsv(): StreamedResponse
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();
        $invoices = $customer
            ? Invoice::with('sale')->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->get()
            : collect();

        ActivityLog::record('user_portal', 'orders_csv_exported', 'User exported orders & invoices CSV.');

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice #', 'Order #', 'Issue Date', 'Due Date', 'Status', 'Delivery Stage', 'Total', 'Paid', 'Balance Due']);
            foreach ($invoices as $inv) {
                fputcsv($out, [
                    $inv->invoice_number,
                    $inv->sale?->sale_number ?? '-',
                    $inv->issue_date?->toDateString() ?? '',
                    $inv->due_date?->toDateString() ?? '',
                    strtoupper((string) $inv->status),
                    ucfirst((string) ($inv->sale?->fulfillment_status ?? 'placed')),
                    number_format((float) $inv->total_amount, 2, '.', ''),
                    number_format((float) $inv->paid_amount, 2, '.', ''),
                    number_format($inv->balanceDue(), 2, '.', ''),
                ]);
            }
            fclose($out);
        }, 'my_orders_invoices_'.$user->id.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function requestDeletion(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
            'current_password' => ['required', 'current_password'],
        ]);

        $pending = AccountDeletionRequest::where('user_id', $user->id)->where('status', 'pending')->first();
        if ($pending) {
            return back()->with('error', 'You already have a pending account deletion request.');
        }

        AccountDeletionRequest::create([
            'user_id' => $user->id,
            'reason' => $data['reason'] ?? 'User requested account deletion.',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        ActivityLog::record('user_portal', 'deletion_requested', "User {$user->email} requested account deletion.");

        return back()->with('success', 'Your account deletion request has been submitted for admin review.');
    }

    public function cancelDeletionRequest(AccountDeletionRequest $deletionRequest): RedirectResponse
    {
        if ((int) $deletionRequest->user_id !== (int) auth()->id()) {
            abort(403);
        }
        if ($deletionRequest->status !== 'pending') {
            return back()->with('error', 'Only pending deletion requests can be cancelled.');
        }

        $deletionRequest->update([
            'status' => 'cancelled',
            'reviewed_at' => now(),
        ]);

        ActivityLog::record('user_portal', 'deletion_cancelled', 'User cancelled pending account deletion request.');

        return back()->with('success', 'Your account deletion request has been cancelled.');
    }

    public function deactivateAccount(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $user = auth()->user();
        $user->update([
            'status' => 'inactive',
            'deactivated_at' => now(),
        ]);

        ActivityLog::record('user_portal', 'self_deactivated', "User {$user->email} deactivated their own account.");

        Auth::logout();
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.login')->with('success', 'Your account has been deactivated. Contact support anytime to reactivate.');
    }

    public function settings(): View
    {
        $user = auth()->user();
        $deletionRequest = AccountDeletionRequest::where('user_id', $user->id)->latest()->first();

        return view('user_panel.settings', compact('user', 'deletionRequest'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'preferred_theme' => ['required', Rule::in(['light', 'dark', 'system'])],
            'preferred_language' => ['required', Rule::in(['en', 'hi', 'es'])],
            'notify_tickets' => ['nullable', 'boolean'],
            'notify_payments' => ['nullable', 'boolean'],
            'notify_inquiries' => ['nullable', 'boolean'],
            'notify_announcements' => ['nullable', 'boolean'],
            'privacy_show_profile' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'preferred_theme' => $data['preferred_theme'],
            'preferred_language' => $data['preferred_language'],
            'notification_preferences' => [
                'tickets' => $request->boolean('notify_tickets'),
                'payments' => $request->boolean('notify_payments'),
                'inquiries' => $request->boolean('notify_inquiries'),
                'announcements' => $request->boolean('notify_announcements'),
            ],
            'privacy_settings' => [
                'show_profile' => $request->boolean('privacy_show_profile'),
            ],
        ]);

        ActivityLog::record('user_portal', 'settings_updated', 'User updated theme, language & notification preferences.');

        if ($request->hasSession()) {
            $request->session()->put('bp_locale', $data['preferred_language']);
        }
        app()->setLocale($data['preferred_language']);

        return back()->with('success', 'Preferences & privacy settings saved!');
    }

    public function activity(Request $request): View
    {
        $user = auth()->user();
        $tab = (string) $request->query('tab', 'all');
        $q = trim((string) $request->query('q', ''));
        $start = $request->query('start_date');
        $end = $request->query('end_date');

        $loginHistory = LoginHistory::where('user_id', $user->id)
            ->when($start, fn ($query) => $query->whereDate('created_at', '>=', $start))
            ->when($end, fn ($query) => $query->whereDate('created_at', '<=', $end))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('event', 'like', "%{$q}%")->orWhere('ip_address', 'like', "%{$q}%")->orWhere('device_label', 'like', "%{$q}%")))
            ->latest('created_at')->limit(40)->get();

        $activityLogs = ActivityLog::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->when($start, fn ($query) => $query->whereDate('created_at', '>=', $start))
            ->when($end, fn ($query) => $query->whereDate('created_at', '<=', $end))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('description', 'like', "%{$q}%")->orWhere('action', 'like', "%{$q}%")))
            ->latest()->paginate(15)->withQueryString();

        $customer = Customer::where('email', $user->email)->first();
        $payments = $customer
            ? Payment::where('customer_id', $customer->id)->latest('payment_date')->limit(20)->get()
            : collect();

        return view('user_panel.activity', compact('user', 'tab', 'q', 'start', 'end', 'loginHistory', 'activityLogs', 'payments'));
    }

    public function exportActivity(): StreamedResponse
    {
        $user = auth()->user();
        $rows = ActivityLog::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(250)
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Timestamp', 'Module', 'Action', 'Description', 'IP Address']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->created_at?->toDateTimeString(),
                    $row->module,
                    $row->action,
                    $row->description,
                    $row->ip_address,
                ]);
            }
            fclose($out);
        }, 'my_activity_history.csv', ['Content-Type' => 'text/csv']);
    }

    public function notifications(Request $request): View
    {
        $user = auth()->user();
        $query = AppNotification::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->latest();

        if ($request->query('filter') === 'unread') {
            $query->where('is_read', false);
        }
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = AppNotification::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return view('user_panel.notifications', compact('user', 'notifications', 'unreadCount'));
    }

    public function markNotificationRead(AppNotification $notification): RedirectResponse
    {
        if ((int) $notification->user_id !== (int) auth()->id()) {
            abort(403);
        }

        $notification->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        AppNotification::withoutGlobalScope('business')
            ->where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All your notifications marked as read.');
    }

    private function activeSessionsForUser(int $userId)
    {
        if (! Schema::hasTable('sessions')) {
            return collect();
        }

        $currentId = request()->session()->getId();

        return DB::table('sessions')
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($s) use ($currentId) {
                return (object) [
                    'id' => $s->id,
                    'ip_address' => $s->ip_address,
                    'device' => LoginHistory::parseDeviceLabel((string) ($s->user_agent ?? '')),
                    'last_active' => date('M d, Y H:i', (int) $s->last_activity),
                    'is_current' => $s->id === $currentId,
                ];
            });
    }
}
