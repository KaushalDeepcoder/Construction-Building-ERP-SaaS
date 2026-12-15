<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase2AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_protected_panels(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/app/dashboard')->assertRedirect(route('login'));
        $this->get('/login')->assertStatus(200);
        $this->get('/forgot-password')->assertStatus(200);
    }

    public function test_super_admin_login_logout_and_panel_isolation(): void
    {
        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);

        $response = $this->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'Secret@123',
        ]);

        $this->assertAuthenticatedAs($superAdmin);
        $response->assertRedirect(route('admin.dashboard', absolute: false));

        // Can access Super Admin dashboard, blocked from Company dashboard
        $this->get('/admin/dashboard')->assertStatus(200);
        $this->get('/app/dashboard')->assertStatus(403);

        // Real logout
        $logoutResponse = $this->post('/logout');
        $this->assertGuest();
        $logoutResponse->assertRedirect(route('login'));
    }

    public function test_company_user_login_sets_tenant_context_and_blocks_super_admin_panel(): void
    {
        $tenant = Tenant::create([
            'name' => 'Skyline Builders',
            'slug' => 'skyline-builders',
            'code' => 'COMP-1001',
            'email' => 'skyline@example.com',
            'status' => 'active',
        ]);

        \App\Models\Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => \App\Models\SubscriptionPlan::create(['name' => 'Skyline Plan', 'slug' => 'skyline-plan', 'monthly_price' => 49, 'yearly_price' => 490, 'currency' => 'USD', 'is_active' => true])->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $companyUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);

        $response = $this->post('/login', [
            'email' => $companyUser->email,
            'password' => 'Secret@123',
        ]);

        $this->assertAuthenticatedAs($companyUser);
        $response->assertRedirect(route('company.dashboard', absolute: false));

        // Can access Company dashboard, blocked from Super Admin dashboard
        $this->get('/app/dashboard')->assertStatus(200);
        $this->assertSame($tenant->id, app(TenantContext::class)->getTenantId());
        $this->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_inactive_user_and_deactivated_tenant_cannot_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Deactivated Co',
            'slug' => 'deactivated-co',
            'code' => 'COMP-1002',
            'email' => 'deactivated@example.com',
            'status' => 'deactivated',
        ]);

        $deactivatedTenantUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);

        $this->post('/login', [
            'email' => $deactivatedTenantUser->email,
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveUser = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'suspended',
            'password' => Hash::make('Secret@123'),
        ]);

        $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_reset_and_confirmation_flows(): void
    {
        $user = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
            'password' => Hash::make('OldSecret@123'),
        ]);

        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email='.$user->email)
            ->assertStatus(200);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecret@123',
            'password_confirmation' => 'NewSecret@123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecret@123', $user->fresh()->password));

        // Password confirmation
        $this->actingAs($user);
        $this->get('/confirm-password')->assertStatus(200);
        $this->post('/confirm-password', [
            'password' => 'NewSecret@123',
        ])->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_permission_middleware_enforces_backend_rbac(): void
    {
        Route::middleware(['web', 'auth', 'tenant.user', 'permission:sites.view'])
            ->get('/_test/sites-protected', fn () => response('ok', 200));

        $tenant = Tenant::create([
            'name' => 'RBAC Co',
            'slug' => 'rbac-co',
            'code' => 'COMP-1003',
            'email' => 'rbac@example.com',
            'status' => 'active',
        ]);

        $permission = Permission::create([
            'module' => 'sites',
            'action' => 'view',
            'name' => 'View Sites',
            'slug' => 'sites.view',
            'scope' => 'tenant',
        ]);

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Site Manager',
            'slug' => 'site-manager',
        ]);

        $userWithoutPerm = User::factory()->create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        $this->actingAs($userWithoutPerm)
            ->get('/_test/sites-protected')
            ->assertStatus(403);

        $role->permissions()->attach($permission->id, ['created_at' => now()]);
        $userWithoutPerm->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);

        $this->actingAs($userWithoutPerm->fresh())
            ->get('/_test/sites-protected')
            ->assertStatus(200);
    }
}
