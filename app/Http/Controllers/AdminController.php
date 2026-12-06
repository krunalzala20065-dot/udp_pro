<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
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

        QueryFilterService::applySort($usersQuery, $request, ['id', 'name', 'email', 'role', 'status', 'last_login_at'], 'id', 'asc');
        $users = $usersQuery->paginate(10)->withQueryString();

        $logsQuery = ActivityLog::with('user')->latest();
        if ($module = $request->query('log_module')) {
            $logsQuery->where('module', $module);
        }
        $activityLogs = $logsQuery->limit(25)->get();

        $systemStats = [
            'users' => User::count(),
            'active_users' => User::where('status', 'active')->count(),
            'customers' => Customer::count(),
            'products' => Product::count(),
            'sales' => Sale::count(),
            'invoices' => Invoice::count(),
            'open_tickets' => Schema::hasTable('support_tickets') ? SupportTicket::whereIn('status', ['open', 'in_progress'])->count() : 0,
            'active_coupons' => Schema::hasTable('coupons') ? Coupon::where('is_active', true)->count() : 0,
            'open_quotations' => Schema::hasTable('quotations') ? Quotation::whereIn('status', ['draft', 'sent', 'accepted'])->count() : 0,
            'pending_tasks' => Schema::hasTable('tasks') ? Task::where('status', '!=', 'completed')->count() : 0,
            'db_driver' => DB::connection()->getDriverName(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];

        $logModules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');

        return view('admin.index', compact('users', 'activityLogs', 'systemStats', 'logModules'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:80'],
            'password' => ['required', Password::min(8)],
        ]);

        $palette = ['#4F46E5', '#0D9488', '#0284C7', '#7C3AED', '#DB2777'];
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'status' => $data['status'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'avatar_color' => $palette[array_rand($palette)],
            'password' => Hash::make($data['password']),
        ]);

        ActivityLog::record('admin', 'user_created', "Admin created user {$user->email} with role {$user->role}.");

        return back()->with('success', "User {$user->name} created.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'job_title' => ['nullable', 'string', 'max:80'],
            'new_password' => ['nullable', Password::min(6)],
        ]);

        if ($user->id === auth()->id() && ($data['role'] !== 'admin' || $data['status'] !== 'active')) {
            return back()->with('error', 'You cannot demote or deactivate your own active admin session.');
        }

        $payload = [
            'name' => ! empty($data['name']) ? $data['name'] : $user->name,
            'email' => ! empty($data['email']) ? $data['email'] : $user->email,
            'role' => $data['role'],
            'status' => $data['status'],
            'job_title' => $data['job_title'] ?? $user->job_title,
        ];

        if (! empty($data['new_password'])) {
            $payload['password'] = Hash::make($data['new_password']);
        }

        $user->update($payload);
        ActivityLog::record('admin', 'user_updated', "Updated user {$user->email} (role: {$user->role}, status: {$user->status}).");

        return back()->with('success', "Updated user {$user->name}.");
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
