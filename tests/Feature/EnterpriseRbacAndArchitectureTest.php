<?php

namespace Tests\Feature;

use App\Helpers\MenuHelper;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Authorization\PermissionCatalogService;
use App\Services\Authorization\PermissionService;
use App\Services\Authorization\RoleService;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnterpriseRbacAndArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private function provisionCompanyWithAdmin(string $name = 'Acme Corp', string $email = 'admin@acme.test', array $modules = ['sites', 'products', 'orders', 'reports']): array
    {
        $plan = SubscriptionPlan::create([
            'name' => $name.' Plan',
            'slug' => strtolower(str_replace(' ', '-', $name)).'-plan-'.uniqid(),
            'monthly_price' => 99,
            'yearly_price' => 990,
            'trial_days' => 14,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        foreach ($modules as $mod) {
            $plan->modules()->create(['module_key' => $mod, 'is_enabled' => true]);
        }

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => $name,
            'email' => 'info@'.uniqid().'.test',
            'status' => 'active',
            'admin_name' => $name.' Admin',
            'admin_email' => $email,
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $company = $tenant->defaultCompany()->firstOrFail();
        $admin = $tenant->users()->firstOrFail();

        return [$tenant, $company, $admin, $plan];
    }

    public function test_company_role_crud_duplicate_toggle_and_system_role_protection(): void
    {
        [$tenant, $company, $admin] = $this->provisionCompanyWithAdmin('Role Co', 'role-admin@test.com');

        $sitesView = Permission::query()->where('slug', 'sites.view')->firstOrFail();
        $sitesCreate = Permission::query()->where('slug', 'sites.create')->firstOrFail();

        // Create role
        $this->actingAs($admin)
            ->post(route('company.roles.store'), [
                'name' => 'Site Viewer',
                'description' => 'Can view sites',
                'status' => 'active',
                'permissions' => [$sitesView->id],
            ])
            ->assertRedirect();

        $role = Role::query()->where('company_id', $company->id)->where('name', 'Site Viewer')->firstOrFail();
        $this->assertFalse($role->is_system);
        $this->assertTrue($role->permissions->contains('id', $sitesView->id));

        // Update role & permissions
        $this->actingAs($admin)
            ->put(route('company.roles.update', $role), [
                'name' => 'Site Editor',
                'description' => 'Updated',
                'status' => 'active',
                'permissions' => [$sitesView->id, $sitesCreate->id],
            ])
            ->assertRedirect(route('company.roles.show', $role));

        $this->assertSame('Site Editor', $role->fresh()->name);
        $this->assertCount(2, $role->fresh()->permissions);

        // Sync permissions directly via permission matrix endpoint (remove sites.create)
        $this->actingAs($admin)
            ->put(route('company.roles.permissions.sync', $role), [
                'permissions' => [$sitesView->id],
            ])
            ->assertRedirect(route('company.roles.permissions', $role));
        $this->assertCount(1, $role->fresh()->permissions);

        // Duplicate & toggle status
        $this->actingAs($admin)->post(route('company.roles.duplicate', $role))->assertRedirect();
        $copy = Role::query()->where('company_id', $company->id)->where('name', 'Site Editor Copy')->firstOrFail();

        $this->actingAs($admin)->patch(route('company.roles.toggle-status', $copy))->assertRedirect();
        $this->assertSame('inactive', $copy->fresh()->status->value);

        // Delete custom role succeeds
        $this->actingAs($admin)->delete(route('company.roles.destroy', $copy))->assertRedirect(route('company.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $copy->id]);

        // System role cannot be deleted
        $systemRole = Role::query()->where('company_id', $company->id)->where('is_system', true)->firstOrFail();
        $this->actingAs($admin)->delete(route('company.roles.destroy', $systemRole))->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
    }

    public function test_multi_role_aggregation_immediate_cache_invalidation_and_action_enforcement(): void
    {
        [$tenant, $company, $admin] = $this->provisionCompanyWithAdmin('Multi Role Co', 'mr-admin@test.com');

        $dashboardView = Permission::query()->where('slug', 'dashboard.view')->firstOrFail();
        $sitesView = Permission::query()->where('slug', 'sites.view')->firstOrFail();
        $sitesCreate = Permission::query()->where('slug', 'sites.create')->firstOrFail();
        $productsView = Permission::query()->where('slug', 'products.view')->firstOrFail();

        $roleService = app(RoleService::class);
        $roleA = $roleService->createRole($company, $admin, [
            'name' => 'Viewer',
            'permission_ids' => [$dashboardView->id, $sitesView->id],
        ]);
        $roleB = $roleService->createRole($company, $admin, [
            'name' => 'Site Creator',
            'permission_ids' => [$sitesCreate->id],
        ]);

        $site = Site::create(['tenant_id' => $tenant->id, 'company_id' => $company->id, 'code' => 'S-1', 'name' => 'Alpha Site', 'status' => 'active']);
        $warehouse = Warehouse::create(['tenant_id' => $tenant->id, 'company_id' => $company->id, 'code' => 'W-1', 'name' => 'Main Store', 'is_active' => true]);

        // Create user with multiple roles, site, and store
        $this->actingAs($admin)
            ->post(route('company.users.store'), [
                'name' => 'Staff One',
                'email' => 'staff1@test.com',
                'password' => 'Secret@123',
                'role_ids' => [$roleA->id, $roleB->id],
                'site_ids' => [$site->id],
                'warehouse_ids' => [$warehouse->id],
            ])
            ->assertRedirect();

        $staff = User::query()->where('email', 'staff1@test.com')->firstOrFail();
        $this->assertCount(1, $staff->assignedSites);
        $this->assertCount(1, $staff->assignedWarehouses);

        // Staff can view & create sites, but cannot view products
        $this->actingAs($staff)->get(route('company.sites.index'))->assertOk();
        $this->actingAs($staff)->get(route('company.sites.create'))->assertOk();
        $this->actingAs($staff)->get(route('company.products.index'))->assertForbidden();

        // Dynamic sidebar hides Products for staff
        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($company);
        $this->actingAs($staff);
        $navJson = json_encode(MenuHelper::getMainNavItems(), JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('Sites / Projects', $navJson);
        $this->assertStringNotContainsString('/app/products', $navJson);

        // Admin grants products.view to roleA -> immediate effect without logout!
        $this->actingAs($admin)->put(route('company.roles.permissions.sync', $roleA), [
            'permissions' => [$dashboardView->id, $sitesView->id, $productsView->id],
        ])->assertRedirect();

        $this->actingAs($staff)->get(route('company.products.index'))->assertOk();

        // Revoking company membership immediately prevents access
        DB::table('company_user')
            ->where('company_id', $company->id)
            ->where('user_id', $staff->id)
            ->update(['status' => 'inactive']);
        app(PermissionService::class)->invalidateUserCache($staff->id, $company->id);

        $this->actingAs($staff)->get(route('company.sites.index'))->assertForbidden();
    }

    public function test_cross_company_role_isolation_and_privilege_escalation_prevention(): void
    {
        [$tenantA, $companyA, $adminA] = $this->provisionCompanyWithAdmin('Alpha Co', 'a@test.com');
        [$tenantB, $companyB, $adminB] = $this->provisionCompanyWithAdmin('Beta Co', 'b@test.com');

        $roleB = Role::query()->where('company_id', $companyB->id)->where('slug', 'manager')->firstOrFail();

        // Admin A cannot view, edit, or sync permissions on Company B's role
        $this->actingAs($adminA)->get(route('company.roles.show', $roleB))->assertForbidden();
        $this->actingAs($adminA)->put(route('company.roles.permissions.sync', $roleB), ['permissions' => []])->assertForbidden();

        // Privilege escalation prevention: user with roles.create + roles.assign_permissions + sites.view
        // CANNOT create/assign a role containing roles.delete or users.create which they do not hold
        $rolesView = Permission::query()->where('slug', 'roles.view')->firstOrFail();
        $rolesCreate = Permission::query()->where('slug', 'roles.create')->firstOrFail();
        $rolesAssign = Permission::query()->where('slug', 'roles.assign_permissions')->firstOrFail();
        $usersCreate = Permission::query()->where('slug', 'users.create')->firstOrFail();

        $limitedRole = app(RoleService::class)->createRole($companyA, $adminA, [
            'name' => 'Limited Role Admin',
            'permission_ids' => [$rolesView->id, $rolesCreate->id, $rolesAssign->id],
        ]);

        $limitedUser = User::create([
            'tenant_id' => $tenantA->id,
            'is_super_admin' => false,
            'name' => 'Limited User',
            'email' => 'limited@test.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
        $limitedUser->tenants()->attach($tenantA->id, ['role_id' => $limitedRole->id, 'status' => 'active', 'is_default' => true]);
        $limitedUser->companies()->attach($companyA->id, ['tenant_id' => $tenantA->id, 'role_id' => $limitedRole->id, 'status' => 'active', 'is_default' => true]);
        $limitedUser->roles()->attach($limitedRole->id, ['tenant_id' => $tenantA->id, 'company_id' => $companyA->id, 'created_at' => now()]);

        $this->actingAs($limitedUser)
            ->post(route('company.roles.store'), [
                'name' => 'Escalated Role',
                'permissions' => [$usersCreate->id],
            ])
            ->assertSessionHasErrors('permissions');
    }

    public function test_architecture_standards_no_inline_scripts_or_duplicate_routes(): void
    {
        // 1. No duplicated route names
        $routes = collect(Route::getRoutes()->getRoutes())->map->getName()->filter()->values();
        $this->assertCount($routes->unique()->count(), $routes, 'Duplicate route names detected.');

        // 2. Layouts and RBAC/Product/Tenant views contain zero inline <script> or inline on* handlers
        $viewsToCheck = [
            resource_path('views/layouts/app.blade.php'),
            resource_path('views/layouts/fullscreen-layout.blade.php'),
            resource_path('views/layouts/backdrop.blade.php'),
            resource_path('views/company/roles/index.blade.php'),
            resource_path('views/company/roles/create.blade.php'),
            resource_path('views/company/roles/edit.blade.php'),
            resource_path('views/company/roles/permissions.blade.php'),
            resource_path('views/company/users/index.blade.php'),
            resource_path('views/company/users/create.blade.php'),
            resource_path('views/company/users/edit.blade.php'),
            resource_path('views/company/products/create.blade.php'),
            resource_path('views/company/products/edit.blade.php'),
            resource_path('views/admin/tenants/create.blade.php'),
            resource_path('views/admin/tenants/edit.blade.php'),
        ];

        foreach ($viewsToCheck as $path) {
            $contents = file_get_contents($path);
            $this->assertStringNotContainsString('<script>', $contents, "Inline <script> found in {$path}");
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit)=/i', $contents, "Inline event handler found in {$path}");
        }

        // 3. Vite manifest exists
        $this->assertFileExists(public_path('build/manifest.json'));
    }
}
