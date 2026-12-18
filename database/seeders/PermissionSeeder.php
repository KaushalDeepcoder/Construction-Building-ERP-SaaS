<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Services\Authorization\PermissionCatalogService;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $actions = ['view', 'create', 'edit', 'delete', 'approve', 'export'];

        $platformModules = ['tenants', 'plans', 'subscriptions', 'payments', 'invoices', 'reports', 'settings', 'support'];
        foreach ($platformModules as $module) {
            foreach ($actions as $action) {
                Permission::query()->firstOrCreate(
                    ['slug' => "platform.{$module}.{$action}"],
                    [
                        'module' => $module,
                        'action' => $action,
                        'name' => ucfirst($action).' '.ucfirst($module),
                        'scope' => 'platform',
                    ]
                );
            }
        }

        $tenantModules = array_merge(array_keys(config('saas.modules', [])), ['users', 'roles', 'settings', 'billing']);
        foreach (array_unique($tenantModules) as $module) {
            foreach ($actions as $action) {
                Permission::query()->firstOrCreate(
                    ['slug' => "{$module}.{$action}"],
                    [
                        'module' => $module,
                        'action' => $action,
                        'name' => ucfirst($action).' '.ucfirst($module),
                        'scope' => 'tenant',
                    ]
                );
            }
        }

        app(PermissionCatalogService::class)->sync();
    }
}
