<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Schema;

class PermissionService
{
    public const DEFAULT_PERMISSIONS = [
        ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'core'],
        ['slug' => 'customers.manage', 'name' => 'Manage Customers (CRM)', 'module' => 'crm'],
        ['slug' => 'products.manage', 'name' => 'Manage Products & Services', 'module' => 'inventory'],
        ['slug' => 'inventory.manage', 'name' => 'Adjust Inventory & Stock', 'module' => 'inventory'],
        ['slug' => 'sales.manage', 'name' => 'Manage Sales & Quotations', 'module' => 'sales'],
        ['slug' => 'purchases.manage', 'name' => 'Manage Suppliers & Purchases', 'module' => 'purchases'],
        ['slug' => 'invoices.manage', 'name' => 'Manage Billing & PDF Invoices', 'module' => 'billing'],
        ['slug' => 'finance.manage', 'name' => 'Manage Income, Expenses & Payments', 'module' => 'finance'],
        ['slug' => 'ai.use', 'name' => 'Use AI Assistant, Agents & Analysis', 'module' => 'ai'],
        ['slug' => 'automations.manage', 'name' => 'Manage & Run Automations', 'module' => 'automations'],
        ['slug' => 'reports.view', 'name' => 'View & Export Reports', 'module' => 'reports'],
        ['slug' => 'data_transfer.use', 'name' => 'Import & Export Excel/CSV', 'module' => 'data'],
        ['slug' => 'tasks.manage', 'name' => 'Manage Team Tasks', 'module' => 'operations'],
        ['slug' => 'tickets.manage', 'name' => 'Manage Support Tickets & Coupons', 'module' => 'operations'],
        ['slug' => 'business.manage', 'name' => 'Manage Business Profile & Switching', 'module' => 'settings'],
        ['slug' => 'admin.manage', 'name' => 'Manage Team Users & Audit Logs', 'module' => 'admin'],
        ['slug' => 'roles.manage', 'name' => 'Manage Roles & Permissions', 'module' => 'admin'],
        ['slug' => 'super_admin.access', 'name' => 'Super Admin Platform Control', 'module' => 'super_admin'],
    ];

    public const ROLE_DEFAULTS = [
        'admin' => '*',
        'manager' => [
            'dashboard.view', 'customers.manage', 'products.manage', 'inventory.manage',
            'sales.manage', 'purchases.manage', 'invoices.manage', 'finance.manage',
            'ai.use', 'automations.manage', 'reports.view', 'data_transfer.use',
            'tasks.manage', 'tickets.manage', 'business.manage',
        ],
        'staff' => [
            'dashboard.view', 'customers.manage', 'products.manage', 'inventory.manage',
            'sales.manage', 'purchases.manage', 'invoices.manage', 'finance.manage',
            'ai.use', 'reports.view', 'data_transfer.use', 'tasks.manage',
        ],
        'user' => [],
    ];

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $permIds = [];
        foreach (self::DEFAULT_PERMISSIONS as $item) {
            $perm = Permission::firstOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'module' => $item['module']]
            );
            $permIds[$item['slug']] = $perm->id;
        }

        $roleMeta = [
            'admin' => ['name' => 'Administrator', 'description' => 'Full business operations, user management & settings access.'],
            'manager' => ['name' => 'Operations Manager', 'description' => 'Full operational modules, business profile, tickets & automations.'],
            'staff' => ['name' => 'Staff Member', 'description' => 'Day-to-day sales, billing, CRM, inventory & AI tools.'],
            'user' => ['name' => 'Portal Customer', 'description' => 'Isolated end-user portal access (orders, shop, tickets, profile).'],
        ];

        foreach ($roleMeta as $slug => $meta) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $meta['name'], 'description' => $meta['description'], 'is_system' => true]
            );

            if ($role->permissions()->count() === 0) {
                $allowed = self::ROLE_DEFAULTS[$slug] ?? [];
                $syncIds = $allowed === '*'
                    ? array_values($permIds)
                    : array_values(array_intersect_key($permIds, array_flip($allowed)));
                $role->permissions()->sync($syncIds);
            }
        }
    }

    public static function userHasPermission(string $roleSlug, bool $isSuperAdmin, string $permissionSlug): bool
    {
        if ($isSuperAdmin) {
            return true;
        }

        try {
            if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
                $role = Role::where('slug', $roleSlug)->first();
                if ($role && $role->permissions()->exists()) {
                    return $role->permissions()->where('slug', $permissionSlug)->exists();
                }
            }
        } catch (\Throwable) {
            // Fall through to static defaults if tables aren't ready.
        }

        $defaults = self::ROLE_DEFAULTS[$roleSlug] ?? [];
        if ($defaults === '*') {
            return $permissionSlug !== 'super_admin.access';
        }

        return in_array($permissionSlug, $defaults, true);
    }
}
