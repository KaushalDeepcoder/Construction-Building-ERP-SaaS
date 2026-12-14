<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8BatchAMastersTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_erp_masters_crud_plan_limits_and_tenant_isolation(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Full Master Plan',
            'slug' => 'full-master-8a',
            'monthly_price' => 99,
            'yearly_price' => 990,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        $plan->limits()->create(['limit_key' => 'max_sites', 'limit_value' => 1]);
        foreach (['sites', 'customers', 'suppliers', 'products', 'warehouses', 'inventory'] as $mod) {
            $plan->modules()->create(['module_key' => $mod, 'is_enabled' => true]);
        }

        $provisioning = app(TenantProvisioningService::class);
        $tenantA = $provisioning->createTenant([
            'name' => 'Master Co A',
            'email' => 'a@master.test',
            'status' => 'active',
            'admin_name' => 'Admin A',
            'admin_email' => 'admin.a@master.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);
        $tenantB = $provisioning->createTenant([
            'name' => 'Master Co B',
            'email' => 'b@master.test',
            'status' => 'active',
            'admin_name' => 'Admin B',
            'admin_email' => 'admin.b@master.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $adminA = $tenantA->users()->firstOrFail();
        $adminB = $tenantB->users()->firstOrFail();

        // Tenant B creates a site
        $this->actingAs($adminB)->post('/app/sites', [
            'code' => 'SITE-B1',
            'name' => 'Beta Tower',
            'estimated_budget' => 500000,
            'status' => 'active',
        ])->assertRedirect(route('company.sites.index'));

        $siteB = Site::withoutTenantScope()->where('tenant_id', $tenantB->id)->firstOrFail();

        // Tenant A creates 1 site (allowed)
        $this->actingAs($adminA)->post('/app/sites', [
            'code' => 'SITE-A1',
            'name' => 'Alpha Villa',
            'estimated_budget' => 250000,
            'status' => 'active',
        ])->assertRedirect(route('company.sites.index'));

        // Tenant A tries 2nd site -> blocked by max_sites = 1
        $this->actingAs($adminA)->post('/app/sites', [
            'code' => 'SITE-A2',
            'name' => 'Alpha Annex',
            'estimated_budget' => 100000,
            'status' => 'planned',
        ])->assertSessionHasErrors('limit');

        // Tenant A cannot edit Tenant B's site (404 via BelongsToTenant)
        $this->actingAs($adminA)->get("/app/sites/{$siteB->id}/edit")->assertStatus(404);

        // Customers, Suppliers, Categories, Units, Products, Warehouses, Inventory, Roles
        $this->actingAs($adminA)->post('/app/customers', ['code' => 'CUST-1', 'name' => 'Client One', 'opening_balance' => 1000])->assertRedirect();
        $this->actingAs($adminA)->post('/app/suppliers', ['code' => 'SUP-1', 'name' => 'Cement Corp', 'opening_balance' => 500])->assertRedirect();
        $this->actingAs($adminA)->post('/app/categories', ['name' => 'Cement'])->assertRedirect();
        $this->actingAs($adminA)->post('/app/units', ['name' => 'Bags', 'short_name' => 'bag'])->assertRedirect();
        $this->actingAs($adminA)->post('/app/products', ['sku' => 'CEM-50', 'name' => 'OPC 53 Cement', 'purchase_price' => 350, 'selling_price' => 400, 'reorder_level' => 20])->assertRedirect();
        $this->actingAs($adminA)->post('/app/warehouses', ['code' => 'WH-1', 'name' => 'Main Yard'])->assertRedirect();
        $this->actingAs($adminA)->post('/app/roles', ['name' => 'Project Auditor'])->assertRedirect();

        $this->actingAs($adminA)->get('/app/dashboard')->assertStatus(200)->assertSee('Alpha Villa');
        $this->actingAs($adminA)->get('/app/inventory')->assertStatus(200);
        $this->actingAs($adminA)->get('/app/roles')->assertStatus(200)->assertSee('Project Auditor');
    }
}
