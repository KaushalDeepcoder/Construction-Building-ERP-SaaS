<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase11MultiDomainArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private function createPlanWithSites(): SubscriptionPlan
    {
        $plan = SubscriptionPlan::create([
            'name' => 'MultiDomain Plan',
            'slug' => 'multidomain-plan',
            'monthly_price' => 99,
            'yearly_price' => 990,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        $plan->modules()->create(['module_key' => 'sites', 'is_enabled' => true]);

        return $plan;
    }

    public function test_all_multi_domain_and_multi_company_scenarios(): void
    {
        $plan = $this->createPlanWithSites();
        $provisioning = app(TenantProvisioningService::class);

        $companyA = $provisioning->createTenant([
            'name' => 'Company Alpha',
            'email' => 'alpha@co.test',
            'status' => 'active',
            'admin_name' => 'User Multi',
            'admin_email' => 'multi@co.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $companyB = $provisioning->createTenant([
            'name' => 'Company Beta',
            'email' => 'beta@co.test',
            'status' => 'active',
            'admin_name' => 'Only Beta',
            'admin_email' => 'onlybeta@co.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $multiUser = User::where('email', 'multi@co.test')->firstOrFail();
        $onlyBetaUser = User::where('email', 'onlybeta@co.test')->firstOrFail();

        // Grant multiUser membership in Company B as well
        $multiUser->tenants()->attach($companyB->id, ['status' => 'active', 'is_default' => false]);

        // Create tenant-scoped sites for cross-tenant isolation checks
        $siteA = Site::create(['tenant_id' => $companyA->id, 'code' => 'SA', 'name' => 'Alpha Site', 'estimated_budget' => 1000, 'status' => 'active']);
        $siteB = Site::create(['tenant_id' => $companyB->id, 'code' => 'SB', 'name' => 'Beta Site', 'estimated_budget' => 1000, 'status' => 'active']);

        // Shared domain -> Company A & Company B
        $sharedDomain = Domain::create([
            'domain' => 'erp.example.com',
            'type' => 'shared',
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => 'active',
        ]);
        $sharedDomain->tenants()->attach($companyA->id, ['is_primary' => false, 'status' => 'active']);
        $sharedDomain->tenants()->attach($companyB->id, ['is_primary' => false, 'status' => 'active']);

        // Custom domain B -> Company A
        $domainA = Domain::create([
            'domain' => 'company-a.com',
            'type' => 'custom',
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => 'active',
        ]);
        $domainA->tenants()->attach($companyA->id, ['is_primary' => true, 'status' => 'active']);

        // Custom domain C -> Company B
        $domainB = Domain::create([
            'domain' => 'company-b.com',
            'type' => 'custom',
            'is_verified' => true,
            'verified_at' => now(),
            'ssl_status' => 'active',
            'status' => 'active',
        ]);
        $domainB->tenants()->attach($companyB->id, ['is_primary' => true, 'status' => 'active']);

        // 1. One domain with one company -> auto-loads company branding on login
        $this->get('http://company-a.com/login')
            ->assertStatus(200)
            ->assertSee('Company Alpha');

        // 2. One domain with multiple companies -> neutral branding on login
        $this->get('http://erp.example.com/login')
            ->assertStatus(200)
            ->assertDontSee('Company Alpha')
            ->assertDontSee('Company Beta');

        // 3 & 5. User authorized for Company B only on shared domain -> auto-selects Company B
        $this->actingAs($onlyBetaUser)
            ->get('http://erp.example.com/app/sites')
            ->assertStatus(200)
            ->assertSee('Beta Site')
            ->assertDontSee('Alpha Site');

        // 5b. User authorized for Company B only cannot access Company A's custom domain
        $this->actingAs($onlyBetaUser)
            ->get('http://company-a.com/app/dashboard')
            ->assertStatus(403);

        // 7. User attempting unauthorized company switching -> 403
        $this->actingAs($onlyBetaUser)
            ->post('http://erp.example.com/app/select-company', ['tenant_id' => $companyA->id])
            ->assertStatus(403);

        // 6. Multi-company user on shared domain -> redirected to company selection screen
        $this->flushSession();
        $this->actingAs($multiUser)
            ->get('http://erp.example.com/app/dashboard')
            ->assertRedirect(route('company.select'));

        $this->actingAs($multiUser)
            ->get('http://erp.example.com/app/select-company')
            ->assertStatus(200)
            ->assertSee('Company Alpha')
            ->assertSee('Company Beta');

        // Switch to Company A -> sees Alpha Site, blocked from Beta Site (404)
        $this->actingAs($multiUser)
            ->post('http://erp.example.com/app/select-company', ['tenant_id' => $companyA->id])
            ->assertRedirect(route('company.dashboard'));

        $this->actingAs($multiUser)
            ->get('http://erp.example.com/app/sites')
            ->assertStatus(200)
            ->assertSee('Alpha Site')
            ->assertDontSee('Beta Site');

        $this->actingAs($multiUser)
            ->get("http://erp.example.com/app/sites/{$siteB->id}/edit")
            ->assertStatus(404);

        // 4. Same multi-company user accessing Company A via its custom domain
        $this->flushSession();
        $this->actingAs($multiUser)
            ->get('http://company-a.com/app/sites')
            ->assertStatus(200)
            ->assertSee('Alpha Site');
    }

    public function test_inactive_and_unverified_custom_domains_are_blocked(): void
    {
        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        // Unverified custom domain cannot be activated by Super Admin
        $this->actingAs($superAdmin)->post('/admin/domains', [
            'domain' => 'unverified.test',
            'type' => 'custom',
            'ssl_status' => 'none',
            'status' => 'active',
        ])->assertSessionHasErrors('status');

        $unverified = Domain::create([
            'domain' => 'unverified.test',
            'type' => 'custom',
            'is_verified' => false,
            'ssl_status' => 'none',
            'status' => 'pending',
        ]);

        // Accessing unverified custom domain -> 403
        $this->get('http://unverified.test/login')->assertStatus(403);

        // Inactive shared domain -> 403
        Domain::create([
            'domain' => 'inactive.test',
            'type' => 'shared',
            'is_verified' => true,
            'ssl_status' => 'active',
            'status' => 'inactive',
        ]);
        $this->get('http://inactive.test/login')->assertStatus(403);

        // Super Admin verifies ownership -> SSL remains 'none' (not auto-marked active)
        $this->actingAs($superAdmin)->post("http://localhost/admin/domains/{$unverified->id}/verify")->assertRedirect();
        $unverified->refresh();
        $this->assertTrue($unverified->is_verified);
        $this->assertSame('none', $unverified->ssl_status);
    }
}
