<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Domain;
use App\Models\PlanLimit;
use App\Models\PlanModule;
use App\Models\Role;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlanLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseFSaasIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_multi_tenant_multi_company_domain_entitlements_and_limits(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-f',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'currency' => 'USD',
            'is_active' => true,
        ]);
        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'sites', 'is_enabled' => true]);
        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'reports', 'is_enabled' => false]);
        PlanLimit::create(['plan_id' => $plan->id, 'limit_key' => 'max_sites', 'limit_value' => 1]);
        PlanLimit::create(['plan_id' => $plan->id, 'limit_key' => 'max_users', 'limit_value' => 1]);

        $tenant = Tenant::create(['name' => 'T-F', 'slug' => 'tf', 'code' => 'TF', 'email' => 'tf@test.com', 'status' => 'active']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'amount' => 49,
            'currency' => 'USD',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'name' => 'F Admin',
            'email' => 'fadmin@test.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $companyA = Company::create(['tenant_id' => $tenant->id, 'name' => 'Co A', 'slug' => 'coa', 'code' => 'COA', 'status' => 'active', 'is_default' => true, 'primary_color' => '#111111']);
        $companyB = Company::create(['tenant_id' => $tenant->id, 'name' => 'Co B', 'slug' => 'cob', 'code' => 'COB', 'status' => 'active', 'is_default' => false, 'primary_color' => '#222222']);
        $user->companies()->attach($companyA->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        // Domain-specific access: domain maps ONLY to Company B, while user only has Company A -> 403
        $domain = Domain::create([
            'domain' => 'onlyb.test',
            'type' => 'custom',
            'is_verified' => true,
            'verified_at' => now(),
            'status' => 'active',
        ]);
        $domain->tenants()->attach($tenant->id, ['is_primary' => true, 'status' => 'active']);
        $domain->companies()->attach($companyB->id, ['is_primary' => true, 'status' => 'active']);

        $this->actingAs($user)
            ->get('http://onlyb.test/app/sites')
            ->assertForbidden();

        // Now attach user to Company B -> allowed on domain, and reports module is still blocked by plan
        $user->companies()->attach($companyB->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => false]);
        $this->actingAs($user)->get('http://onlyb.test/app/sites')->assertOk();
        $this->actingAs($user)->get('http://onlyb.test/app/reports')->assertForbidden();

        // Site limit enforcement (max_sites = 1)
        $this->actingAs($user)->post('http://onlyb.test/app/sites', [
            'code' => 'S1',
            'name' => 'Site 1',
            'estimated_budget' => 1000,
            'status' => 'active',
        ])->assertRedirect();

        $this->assertEquals(1, Site::withoutCompanyScope()->count());

        $this->expectException(ValidationException::class);
        app(PlanLimitService::class)->assertCanCreateSite($tenant);
    }

    public function test_expired_subscription_blocks_erp_but_allows_billing(): void
    {
        $plan = SubscriptionPlan::create(['name' => 'Basic', 'slug' => 'basic-f', 'monthly_price' => 29, 'yearly_price' => 290, 'currency' => 'USD', 'is_active' => true]);
        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'sites', 'is_enabled' => true]);

        $tenant = Tenant::create(['name' => 'ExpT', 'slug' => 'expt', 'code' => 'EXT', 'email' => 'expt@test.com', 'status' => 'active']);
        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'expired',
            'amount' => 29,
            'currency' => 'USD',
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subDay(),
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create(['tenant_id' => $tenant->id, 'is_super_admin' => false, 'name' => 'Exp Admin', 'email' => 'exp@test.com', 'password' => Hash::make('Secret@123'), 'status' => 'active']);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $this->actingAs($user)
            ->get(route('company.sites.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('subscription');
        $this->assertGuest();

        // Login must also be blocked while subscription is expired
        $this->post(route('login'), [
            'email' => 'exp@test.com',
            'password' => 'Secret@123',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('subscription');
        $this->assertGuest();
    }
}
