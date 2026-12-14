<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Domain;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseACompanyArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_provisioning_creates_default_company_and_membership(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'monthly_price' => 49,
            'yearly_price' => 490,
            'currency' => 'USD',
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'Acme Construction',
            'email' => 'acme@example.com',
            'admin_name' => 'Acme Admin',
            'admin_email' => 'admin@acme.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $this->assertDatabaseHas('companies', [
            'tenant_id' => $tenant->id,
            'name' => 'Acme Construction',
            'is_default' => true,
            'status' => 'active',
        ]);

        $company = $tenant->defaultCompany()->first();
        $user = User::where('email', 'admin@acme.test')->firstOrFail();

        $this->assertDatabaseHas('company_user', [
            'tenant_id' => $tenant->id,
            'company_id' => $company->id,
            'user_id' => $user->id,
            'status' => 'active',
            'is_default' => true,
        ]);
    }

    public function test_user_can_belong_to_multiple_companies_and_switch_within_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'MultiCo Tenant',
            'slug' => 'multico',
            'code' => 'MCO',
            'email' => 'mco@example.com',
            'status' => 'active',
        ]);

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Tenant Admin',
            'slug' => 'tenant_admin',
            'is_system' => true,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'name' => 'Multi User',
            'email' => 'multi@example.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $companyA = Company::create([
            'tenant_id' => $tenant->id,
            'name' => 'Builder Division',
            'slug' => 'builder-division',
            'code' => 'BLD',
            'status' => 'active',
            'is_default' => true,
        ]);
        $companyB = Company::create([
            'tenant_id' => $tenant->id,
            'name' => 'Enterprise Division',
            'slug' => 'enterprise-division',
            'code' => 'ENT',
            'status' => 'active',
            'is_default' => false,
        ]);

        $user->companies()->attach($companyA->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($companyB->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => false]);

        $this->actingAs($user)
            ->post(route('company.companies.switch', $companyB))
            ->assertRedirect();

        $this->assertEquals($companyB->id, session('active_company_id'));
    }

    public function test_cross_tenant_company_access_and_switching_are_blocked(): void
    {
        $tenant1 = Tenant::create(['name' => 'T1', 'slug' => 't1', 'code' => 'T1', 'email' => 't1@test.com', 'status' => 'active']);
        $tenant2 = Tenant::create(['name' => 'T2', 'slug' => 't2', 'code' => 'T2', 'email' => 't2@test.com', 'status' => 'active']);

        $role1 = Role::create(['tenant_id' => $tenant1->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user1 = User::create([
            'tenant_id' => $tenant1->id,
            'is_super_admin' => false,
            'name' => 'User 1',
            'email' => 'u1@test.com',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
        $user1->roles()->attach($role1->id, ['tenant_id' => $tenant1->id, 'created_at' => now()]);
        $user1->tenants()->attach($tenant1->id, ['role_id' => $role1->id, 'status' => 'active', 'is_default' => true]);

        $company1 = Company::create(['tenant_id' => $tenant1->id, 'name' => 'C1', 'slug' => 'c1', 'code' => 'C1', 'status' => 'active', 'is_default' => true]);
        $company2 = Company::create(['tenant_id' => $tenant2->id, 'name' => 'C2', 'slug' => 'c2', 'code' => 'C2', 'status' => 'active', 'is_default' => true]);

        $user1->companies()->attach($company1->id, ['tenant_id' => $tenant1->id, 'role_id' => $role1->id, 'status' => 'active', 'is_default' => true]);

        // BelongsToTenant blocks route model binding across tenants (404) or policy blocks (403)
        $response = $this->actingAs($user1)->post(route('company.companies.switch', $company2));
        $this->assertTrue(in_array($response->getStatusCode(), [403, 404], true));
    }

    public function test_many_to_many_domain_company_mapping_and_company_settings(): void
    {
        $tenant = Tenant::create(['name' => 'DomainTenant', 'slug' => 'dt', 'code' => 'DT', 'email' => 'dt@test.com', 'status' => 'active']);
        $c1 = Company::create(['tenant_id' => $tenant->id, 'name' => 'Alpha Co', 'slug' => 'alpha', 'code' => 'ALP', 'status' => 'active', 'is_default' => true, 'vat_percent' => 15.00, 'primary_color' => '#112233']);
        $c2 = Company::create(['tenant_id' => $tenant->id, 'name' => 'Beta Co', 'slug' => 'beta', 'code' => 'BET', 'status' => 'active', 'is_default' => false, 'vat_percent' => 10.00, 'primary_color' => '#445566']);

        $domain = Domain::create([
            'domain' => 'erp.alphabeta.test',
            'type' => 'custom',
            'is_verified' => true,
            'verified_at' => now(),
            'status' => 'active',
        ]);

        $domain->tenants()->attach($tenant->id, ['is_primary' => true, 'status' => 'active']);
        $domain->companies()->attach($c1->id, ['is_primary' => true, 'status' => 'active']);
        $domain->companies()->attach($c2->id, ['is_primary' => false, 'status' => 'active']);

        $this->assertCount(2, $domain->activeCompanies()->get());

        $c1->setSetting('invoice_prefix', 'ALP-INV', 'invoicing', 'string');
        $c2->setSetting('invoice_prefix', 'BET-INV', 'invoicing', 'string');

        $this->assertSame('ALP-INV', $c1->getSetting('invoice_prefix', null, 'invoicing'));
        $this->assertSame('BET-INV', $c2->getSetting('invoice_prefix', null, 'invoicing'));
    }
}
