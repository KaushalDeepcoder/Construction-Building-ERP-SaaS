<?php

namespace App\Services\Authorization;

use App\Models\Permission;
use Illuminate\Support\Collection;

class PermissionCatalogService
{
    /**
     * Authoritative definition of all ERP modules, labels, subscription module keys, and supported actions.
     *
     * @return array<string, array{label: string, subscription_module: string|null, actions: list<string>}>
     */
    public static function definitions(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'subscription_module' => null,
                'actions' => ['view'],
            ],
            'sites' => [
                'label' => 'Sites / Projects',
                'subscription_module' => 'sites',
                'actions' => ['view', 'create', 'edit', 'delete', 'export'],
            ],
            'site_budgets' => [
                'label' => 'Site Budgets',
                'subscription_module' => 'budgets',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'customers' => [
                'label' => 'Customers',
                'subscription_module' => 'customers',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'suppliers' => [
                'label' => 'Suppliers',
                'subscription_module' => 'suppliers',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'products' => [
                'label' => 'Products',
                'subscription_module' => 'products',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'materials' => [
                'label' => 'Materials',
                'subscription_module' => 'products',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'categories' => [
                'label' => 'Categories',
                'subscription_module' => 'products',
                'actions' => ['view', 'create', 'delete'],
            ],
            'units' => [
                'label' => 'Units',
                'subscription_module' => 'products',
                'actions' => ['view', 'create', 'delete'],
            ],
            'warehouses' => [
                'label' => 'Warehouses / Stores',
                'subscription_module' => 'warehouses',
                'actions' => ['view', 'create', 'delete'],
            ],
            'inventory' => [
                'label' => 'Inventory & Transfers',
                'subscription_module' => 'inventory',
                'actions' => ['view', 'edit'],
            ],
            'purchases' => [
                'label' => 'Purchases & Returns',
                'subscription_module' => 'purchases',
                'actions' => ['view', 'create', 'edit', 'delete', 'approve'],
            ],
            'orders' => [
                'label' => 'Orders & LPOs',
                'subscription_module' => 'sales',
                'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'reject'],
            ],
            'sales' => [
                'label' => 'Sales & Returns',
                'subscription_module' => 'sales',
                'actions' => ['view', 'create'],
            ],
            'invoices' => [
                'label' => 'Invoices',
                'subscription_module' => 'sales',
                'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export'],
            ],
            'wastage' => [
                'label' => 'Wastage',
                'subscription_module' => 'wastage',
                'actions' => ['view', 'create'],
            ],
            'expenses' => [
                'label' => 'Expenses',
                'subscription_module' => 'expenses',
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'accounts' => [
                'label' => 'Accounts & Bank',
                'subscription_module' => 'accounting',
                'actions' => ['view', 'create', 'edit', 'delete', 'approve'],
            ],
            'payments' => [
                'label' => 'Payments & Statements',
                'subscription_module' => 'payments',
                'actions' => ['view', 'create', 'delete'],
            ],
            'reports' => [
                'label' => 'Reports & Analytics',
                'subscription_module' => 'reports',
                'actions' => ['view', 'export'],
            ],
            'users' => [
                'label' => 'Users',
                'subscription_module' => null,
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'roles' => [
                'label' => 'Roles & Permissions',
                'subscription_module' => null,
                'actions' => ['view', 'create', 'edit', 'delete', 'assign_permissions'],
            ],
            'settings' => [
                'label' => 'Company Settings',
                'subscription_module' => null,
                'actions' => ['view', 'edit'],
            ],
            'companies' => [
                'label' => 'Operating Companies',
                'subscription_module' => null,
                'actions' => ['view', 'create', 'edit', 'delete'],
            ],
            'support' => [
                'label' => 'Support Tickets',
                'subscription_module' => null,
                'actions' => ['view', 'create'],
            ],
        ];
    }

    public static function subscriptionModuleFor(string $module): ?string
    {
        return self::definitions()[$module]['subscription_module'] ?? null;
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'assign_permissions' => 'Assign Permissions',
            default => ucfirst(str_replace('_', ' ', $action)),
        };
    }

    /**
     * Idempotently synchronize all catalog permissions into the database.
     *
     * @return Collection<int, Permission>
     */
    public function sync(): Collection
    {
        $definitions = self::definitions();

        foreach ($definitions as $module => $config) {
            foreach ($config['actions'] as $action) {
                $slug = "{$module}.{$action}";
                $name = "{$config['label']} - ".self::actionLabel($action);

                Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'module' => $module,
                        'action' => $action,
                        'name' => $name,
                        'scope' => 'tenant',
                        'description' => "Allows {$action} on {$config['label']}.",
                    ]
                );
            }
        }

        return Permission::query()->where('scope', 'tenant')->orderBy('module')->orderBy('id')->get();
    }

    /**
     * Default system role templates seeded for each newly created Company.
     *
     * @return list<array{name: string, slug: string, description: string, is_system: bool, permissions: list<string>|string}>
     */
    public static function defaultRoleTemplates(): array
    {
        return [
            [
                'name' => 'Company Admin',
                'slug' => 'company-admin',
                'description' => 'Full company administration access across all subscribed modules.',
                'is_system' => true,
                'permissions' => '*',
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Operational management across sites, inventory, purchases, orders, and reports.',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'sites.view', 'sites.create', 'sites.edit', 'sites.export',
                    'site_budgets.view', 'site_budgets.create', 'site_budgets.edit',
                    'customers.view', 'customers.create', 'customers.edit',
                    'suppliers.view', 'suppliers.create', 'suppliers.edit',
                    'products.view', 'products.create', 'products.edit',
                    'materials.view', 'materials.create', 'materials.edit',
                    'categories.view', 'units.view', 'warehouses.view',
                    'inventory.view', 'inventory.edit',
                    'purchases.view', 'purchases.create', 'purchases.edit', 'purchases.approve',
                    'orders.view', 'orders.create', 'orders.edit', 'orders.approve', 'orders.reject',
                    'sales.view', 'sales.create',
                    'invoices.view', 'invoices.create', 'invoices.approve', 'invoices.export',
                    'wastage.view', 'wastage.create',
                    'reports.view', 'reports.export',
                    'support.view', 'support.create',
                ],
            ],
            [
                'name' => 'Accountant',
                'slug' => 'accountant',
                'description' => 'Financial, invoicing, expense, payment, and reporting access.',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'suppliers.view',
                    'purchases.view', 'orders.view', 'sales.view',
                    'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.approve', 'invoices.export',
                    'expenses.view', 'expenses.create', 'expenses.edit',
                    'accounts.view', 'accounts.create', 'accounts.edit', 'accounts.approve',
                    'payments.view', 'payments.create',
                    'reports.view', 'reports.export',
                ],
            ],
            [
                'name' => 'Site Manager',
                'slug' => 'site-manager',
                'description' => 'Site operations, budgets, orders, and wastage tracking.',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'sites.view', 'sites.edit',
                    'site_budgets.view',
                    'products.view', 'materials.view',
                    'inventory.view',
                    'orders.view', 'orders.create', 'orders.edit',
                    'wastage.view', 'wastage.create',
                    'expenses.view', 'expenses.create',
                    'reports.view',
                ],
            ],
            [
                'name' => 'Store Manager',
                'slug' => 'store-manager',
                'description' => 'Warehouse stock, purchases, transfers, and material control.',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'products.view', 'products.create', 'products.edit',
                    'materials.view', 'materials.create', 'materials.edit',
                    'categories.view', 'categories.create',
                    'units.view', 'units.create',
                    'warehouses.view',
                    'inventory.view', 'inventory.edit',
                    'purchases.view', 'purchases.create', 'purchases.approve',
                    'orders.view', 'orders.approve',
                    'wastage.view', 'wastage.create',
                    'reports.view',
                ],
            ],
        ];
    }

    /**
     * Grouped permission metadata for the Permission Assignment Matrix UI.
     *
     * @return Collection<string, array{module: string, label: string, subscription_module: string|null, permissions: Collection<int, Permission>}>
     */
    public function groupedPermissions(?Collection $availableModules = null): Collection
    {
        if (Permission::query()->where('scope', 'tenant')->count() === 0 || ! Permission::query()->where('slug', 'roles.assign_permissions')->exists()) {
            $this->sync();
        }

        $all = Permission::query()
            ->where('scope', 'tenant')
            ->orderBy('module')
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        $definitions = self::definitions();
        $result = collect();

        foreach ($definitions as $module => $meta) {
            if ($availableModules !== null && $meta['subscription_module'] !== null && ! $availableModules->contains($meta['subscription_module'])) {
                continue;
            }

            $items = $all->get($module, collect())
                ->whereIn('action', $meta['actions'])
                ->values();
            if ($items->isEmpty()) {
                continue;
            }

            $result->put($module, [
                'module' => $module,
                'label' => $meta['label'],
                'subscription_module' => $meta['subscription_module'],
                'permissions' => $items,
            ]);
        }

        return $result;
    }
}
