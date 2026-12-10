<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\AccountDeletionRequest;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\LoginHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\MessagingService;
use App\Services\PermissionService;
use App\Services\QueryFilterService;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        if (Schema::hasTable('roles') && Role::count() === 0) {
            PermissionService::seedDefaults();
        }

        $usersQuery = User::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        if ($role = $request->query('role')) {
            $usersQuery->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $usersQuery->where('status', $status);
        }

        QueryFilterService::applySort($usersQuery, $request, ['id', 'name', 'email', 'role', 'status', 'last_login_at'], 'id', 'asc');
        $users = $usersQuery->paginate(10)->withQueryString();

        $logsQuery = ActivityLog::with('user')->latest();
        if ($module = $request->query('log_module')) {
            $logsQuery->where('module', $module);
        }
        $activityLogs = $logsQuery->limit(25)->get();

        $systemStats = [
            'users' => User::count(),
            'active_users' => User::where('status', 'active')->whereNull('suspended_at')->count(),
            'inactive_users' => User::where('status', '!=', 'active')->orWhereNotNull('suspended_at')->count(),
            'new_registrations' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'customers' => Customer::count(),
            'products' => Product::count(),
            'sales' => Sale::count(),
            'total_revenue' => (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount'),
            'invoices' => Invoice::count(),
            'pending_payments' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum(DB::raw('total_amount - paid_amount')),
            'open_tickets' => Schema::hasTable('support_tickets') ? SupportTicket::whereIn('status', ['open', 'in_progress', 'waiting_for_user'])->count() : 0,
            'pending_inquiries' => Schema::hasTable('inquiries') ? Inquiry::whereIn('status', ['new', 'in_review', 'follow_up'])->count() : 0,
            'unresolved_feedback' => Schema::hasTable('feedbacks') ? Feedback::whereIn('status', ['new', 'reviewed'])->count() : 0,
            'pending_deletions' => Schema::hasTable('account_deletion_requests') ? AccountDeletionRequest::where('status', 'pending')->count() : 0,
            'system_notifications' => Schema::hasTable('app_notifications') ? AppNotification::where('is_read', false)->count() : 0,
            'active_coupons' => Schema::hasTable('coupons') ? Coupon::where('is_active', true)->count() : 0,
            'open_quotations' => Schema::hasTable('quotations') ? Quotation::whereIn('status', ['draft', 'sent', 'accepted'])->count() : 0,
            'pending_tasks' => Schema::hasTable('tasks') ? Task::where('status', '!=', 'completed')->count() : 0,
            'db_driver' => DB::connection()->getDriverName(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];

        $logModules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $availableRoles = Schema::hasTable('roles') ? Role::orderBy('id')->get() : collect();

        return view('admin.index', compact('users', 'activityLogs', 'systemStats', 'logModules', 'availableRoles'));
    }

    public function showUser(User $user): View
    {
        $loginHistory = Schema::hasTable('login_histories')
            ? LoginHistory::where('user_id', $user->id)->latest('created_at')->limit(20)->get()
            : collect();
        $activity = ActivityLog::withoutGlobalScope('business')->where('user_id', $user->id)->latest()->limit(20)->get();
        $deletionRequests = Schema::hasTable('account_deletion_requests')
            ? AccountDeletionRequest::where('user_id', $user->id)->latest('requested_at')->get()
            : collect();

        return view('admin.user-show', compact('user', 'loginHistory', 'activity', 'deletionRequests'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validRoles = Schema::hasTable('roles') ? Role::pluck('slug')->all() : User::ROLES;
        if ($validRoles === []) {
            $validRoles = User::ROLES;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in($validRoles)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:80'],
            'password' => ['required', Password::min(8)],
        ]);

        $palette = ['#059669', '#0D9488', '#0284C7', '#7C3AED', '#DB2777'];
        $activeBiz = BusinessContext::activeBusiness();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'current_business_id' => $activeBiz?->id,
            'status' => $data['status'],
            'is_verified' => true,
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'avatar_color' => $palette[array_rand($palette)],
            'password' => Hash::make($data['password']),
        ]);

        if ($activeBiz && ! $user->isPortalUser()) {
            $activeBiz->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
        }

        ActivityLog::record('admin', 'user_created', "Admin created user {$user->email} with role {$user->role}.");

        $biz = $activeBiz ?? BusinessProfile::current();
        $loginRoute = $user->isPortalUser() ? route('user.login') : route('login');
        MessagingService::dispatchEmailEvent(
            'welcome',
            $user->email,
            new CustomerUpdateMail(
                "Your {$biz->business_name} Account Is Ready",
                'Account Created by Administrator',
                $user->name,
                "An account has been created for you on {$biz->business_name}.\nEmail: {$user->email}\nRole: ".ucfirst($user->role),
                'Sign In Now',
                $loginRoute,
                $biz
            ),
            "Admin created user welcome email ({$user->email})",
            $biz
        );

        if ($user->phone) {
            MessagingService::dispatchWhatsAppEvent(
                'welcome',
                $user->phone,
                "Welcome to {$biz->business_name}, {$user->name}! Your ".ucfirst($user->role)." account ({$user->email}) is ready.",
                $user->email,
                null,
                $biz
            );
        }

        return back()->with('success', "User {$user->name} created.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validRoles = Schema::hasTable('roles') ? Role::pluck('slug')->all() : User::ROLES;
        if ($validRoles === []) {
            $validRoles = User::ROLES;
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in($validRoles)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'job_title' => ['nullable', 'string', 'max:80'],
            'new_password' => ['nullable', Password::min(6)],
        ]);

        if ($user->id === auth()->id() && ((! $user->isSuperAdmin() && $data['role'] !== 'admin') || $data['status'] !== 'active')) {
            return back()->with('error', 'You cannot demote or deactivate your own active admin session.');
        }

        $payload = [
            'name' => ! empty($data['name']) ? $data['name'] : $user->name,
            'email' => ! empty($data['email']) ? $data['email'] : $user->email,
            'role' => $data['role'],
            'status' => $data['status'],
            'deactivated_at' => $data['status'] === 'inactive' ? ($user->deactivated_at ?? now()) : null,
            'job_title' => $data['job_title'] ?? $user->job_title,
        ];

        if (! empty($data['new_password'])) {
            $payload['password'] = Hash::make($data['new_password']);
        }

        $user->update($payload);

        if ($activeBiz = BusinessContext::activeBusiness()) {
            if (! $user->isPortalUser()) {
                $activeBiz->members()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
            }
        }

        ActivityLog::record('admin', 'user_updated', "Updated user {$user->email} (role: {$user->role}, status: {$user->status}).");

        return back()->with('success', "Updated user {$user->name}.");
    }

    public function toggleVerifyUser(User $user): RedirectResponse
    {
        $next = ! $user->is_verified;
        $user->update([
            'is_verified' => $next,
            'email_verified_at' => $next ? ($user->email_verified_at ?? now()) : null,
        ]);

        ActivityLog::record('admin', 'user_verification', ($next ? 'Verified' : 'Unverified')." account {$user->email}.");

        return back()->with('success', "User {$user->name} verification updated.");
    }

    public function toggleSuspendUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $isSuspended = $user->suspended_at !== null;
        $user->update([
            'suspended_at' => $isSuspended ? null : now(),
            'status' => $isSuspended ? 'active' : 'inactive',
        ]);

        if (! $isSuspended && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLog::record('admin', $isSuspended ? 'user_restored' : 'user_suspended', ($isSuspended ? 'Restored' : 'Suspended')." account {$user->email}.");

        return back()->with('success', $isSuspended ? "User {$user->name} restored." : "User {$user->name} suspended.");
    }

    public function exportUsersCsv(SpreadsheetService $sheets): StreamedResponse
    {
        $rows = User::orderBy('id')->get()->map(fn (User $u) => [
            $u->id,
            $u->name,
            $u->email,
            $u->role,
            $u->status,
            $u->is_verified ? 'Yes' : 'No',
            $u->suspended_at ? 'Suspended' : 'Clear',
            $u->last_login_at?->toDateTimeString() ?? 'Never',
        ])->all();

        return $sheets->streamCsv(
            'bizpilot_users_'.date('Ymd').'.csv',
            ['ID', 'Name', 'Email', 'Role', 'Status', 'Verified', 'Suspension', 'Last Login'],
            $rows
        );
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account while signed in.');
        }

        $email = $user->email;
        $user->delete();
        ActivityLog::record('admin', 'user_deleted', "Deleted user {$email}.");

        return back()->with('success', "User {$email} deleted.");
    }
}
