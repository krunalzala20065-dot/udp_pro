<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\AiCommandService;
use App\Services\BusinessContext;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function index(): View
    {
        PermissionService::seedDefaults();

        $businesses = BusinessProfile::with('owner')->orderBy('id')->get();
        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissions = Permission::orderBy('module')->orderBy('id')->get();

        $globalStats = [
            'businesses' => BusinessProfile::count(),
            'active_businesses' => BusinessProfile::where('status', 'active')->count(),
            'total_users' => User::count(),
            'super_admins' => User::where('is_super_admin', true)->count(),
            'total_customers' => Customer::withoutGlobalScope('business')->count(),
            'total_products' => Product::withoutGlobalScope('business')->count(),
            'total_sales' => (float) Sale::withoutGlobalScope('business')->where('status', '!=', 'cancelled')->sum('total_amount'),
            'total_invoices' => Invoice::withoutGlobalScope('business')->count(),
        ];

        $globalLogs = ActivityLog::withoutGlobalScope('business')->with('user')->latest()->limit(25)->get();
        $aiStatus = AiCommandService::providerStatus();

        return view('super_admin.index', compact(
            'businesses',
            'roles',
            'permissions',
            'globalStats',
            'globalLogs',
            'aiStatus'
        ));
    }

    public function storeBusiness(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
        ]);

        $business = BusinessProfile::create([
            ...$data,
            'user_id' => auth()->id(),
            'invoice_prefix' => 'INV-',
            'fiscal_year_start' => 'April',
            'status' => 'active',
        ]);
        $business->members()->syncWithoutDetaching([auth()->id() => ['role' => 'admin']]);

        ActivityLog::record('super_admin', 'business_created', "Super Admin created business '{$business->business_name}'.");

        return back()->with('success', "Business '{$business->business_name}' created.");
    }

    public function toggleBusinessStatus(BusinessProfile $business): RedirectResponse
    {
        $next = $business->status === 'active' ? 'suspended' : 'active';
        $business->update(['status' => $next]);

        ActivityLog::record('super_admin', 'business_toggled', "Business '{$business->business_name}' set to {$next}.");

        return back()->with('success', "Business '{$business->business_name}' is now {$next}.");
    }

    public function switchToBusiness(BusinessProfile $business): RedirectResponse
    {
        BusinessContext::setActiveBusinessId($business->id);
        ActivityLog::record('super_admin', 'business_switched', "Super Admin switched workspace into '{$business->business_name}'.");

        return redirect()->route('dashboard')->with('success', "Switched active workspace to {$business->business_name}.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $slug = Str::slug($data['name'], '_');
        if (Role::where('slug', $slug)->exists()) {
            return back()->with('error', "Role '{$slug}' already exists.");
        }

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        ActivityLog::record('super_admin', 'role_created', "Created role '{$role->name}'.");

        return back()->with('success', "Role '{$role->name}' created.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        ActivityLog::record('super_admin', 'role_permissions_updated', "Updated permissions for role '{$role->name}'.");

        return back()->with('success', "Updated permissions for {$role->name}.");
    }
}
