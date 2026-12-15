<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PlanModule;
use App\Models\Product;
use App\Models\Role;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseBMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function seedTenantWithTwoCompanies(): array
    {
        $tenant = Tenant::create([
            'name' => 'PhaseB Tenant',
            'slug' => 'phaseb',
            'code' => 'PHB',
            'email' => 'phb@test.com',
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro-b',
            'monthly_price' => 99,
            'yearly_price' => 990,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        foreach (['sites', 'customers', 'suppliers', 'products', 'warehouses', 'inventory', 'purchases', 'sales', 'accounting', 'reports'] as $mod) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $mod, 'is_enabled' => true]);
        }

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'amount' => 99,
            'currency' => 'USD',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'is_super_admin' => false,
            'name' => 'Admin User',
            'email' => 'admin@phb.test',
            'password' => Hash::make('Secret@123'),
            'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $companyA = Company::create(['tenant_id' => $tenant->id, 'name' => 'Company A', 'slug' => 'comp-a', 'code' => 'CA', 'status' => 'active', 'is_default' => true]);
        $companyB = Company::create(['tenant_id' => $tenant->id, 'name' => 'Company B', 'slug' => 'comp-b', 'code' => 'CB', 'status' => 'active', 'is_default' => false]);

        $user->companies()->attach($companyA->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($companyB->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => false]);

        return [$tenant, $user, $companyA, $companyB];
    }

    public function test_master_data_crud_relationships_and_company_isolation(): void
    {
        [$tenant, $user, $companyA, $companyB] = $this->seedTenantWithTwoCompanies();

        // Create Customer, Site (with supervisor), Warehouse, Category, Unit, Material, Product (with BOM & conversion), Supplier in Company A
        $this->actingAs($user)
            ->post(route('company.customers.store'), [
                'code' => 'CUST-A1',
                'name' => 'Customer A1',
                'is_active' => 1,
            ])
            ->assertRedirect(route('company.customers.index'));

        $customerA = Customer::withoutCompanyScope()->where('code', 'CUST-A1')->firstOrFail();
        $this->assertEquals($companyA->id, $customerA->company_id);

        $this->actingAs($user)
            ->post(route('company.sites.store'), [
                'code' => 'SITE-A1',
                'name' => 'Site A1',
                'customer_id' => $customerA->id,
                'nearby_store' => 'hardware_store',
                'supervisor_ids' => [$user->id],
                'estimated_budget' => 50000,
                'status' => 'active',
            ])
            ->assertRedirect(route('company.sites.index'));

        $siteA = Site::withoutCompanyScope()->where('code', 'SITE-A1')->firstOrFail();
        $this->assertEquals($companyA->id, $siteA->company_id);
        $this->assertEquals($customerA->id, $siteA->customer_id);
        $this->assertCount(1, $siteA->managers);

        $this->actingAs($user)->post(route('company.categories.store'), ['name' => 'Steel', 'is_active' => 1])->assertRedirect();
        $this->actingAs($user)->post(route('company.units.store'), ['name' => 'Kilogram', 'short_name' => 'kg', 'is_active' => 1])->assertRedirect();
        $this->actingAs($user)->post(route('company.warehouses.store'), ['code' => 'WH-A1', 'name' => 'Warehouse A1', 'is_active' => 1])->assertRedirect();
        $this->actingAs($user)->post(route('company.suppliers.store'), ['code' => 'SUP-A1', 'name' => 'Supplier A1', 'is_active' => 1])->assertRedirect();

        $cat = Category::withoutCompanyScope()->firstOrFail();
        $unit = Unit::withoutCompanyScope()->firstOrFail();

        // Create Material
        $this->actingAs($user)->post(route('company.materials.store'), [
            'sku' => 'MAT-001',
            'name' => 'Cement Bag',
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'purchase_price' => 10,
            'selling_price' => 12,
            'reorder_level' => 5,
            'is_active' => 1,
        ])->assertRedirect(route('company.materials.index'));

        $mat = Product::withoutCompanyScope()->where('sku', 'MAT-001')->firstOrFail();
        $this->assertSame(0, $mat->is_product);

        // Create Product with conversion_rate = 50 and BOM material
        $this->actingAs($user)->post(route('company.products.store'), [
            'sku' => 'PROD-001',
            'name' => 'Concrete Block',
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'purchase_unit' => 'pallet',
            'conversion_rate' => 50,
            'purchase_price' => 100,
            'selling_price' => 150,
            'reorder_level' => 10,
            'materials' => [
                ['material_id' => $mat->id, 'quantity' => 2.5, 'unit_type' => 'kg'],
            ],
            'is_active' => 1,
        ])->assertRedirect(route('company.products.index'));

        $prod = Product::withoutCompanyScope()->where('sku', 'PROD-001')->firstOrFail();
        $this->assertEquals(100.0, $prod->purchaseQtyToStock(2));
        $this->assertEquals(2.0, $prod->stockQtyToPurchase(100));
        $this->assertCount(1, $prod->materials);

        // Switch to Company B -> Company A records must NOT be visible
        $this->actingAs($user)
            ->post(route('company.companies.switch', $companyB))
            ->assertRedirect();

        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($companyB);

        $this->assertCount(0, Site::all());
        $this->assertCount(0, Customer::all());
        $this->assertCount(0, Supplier::all());
        $this->assertCount(0, Warehouse::all());
        $this->assertCount(0, Product::all());
        $this->actingAs($user)
            ->get(route('company.products.create'))
            ->assertOk()
            ->assertSee('Product Images')
            ->assertSee('Stock Management (Store-Wise)')
            ->assertSee('Purchase Unit')
            ->assertSee('Conversion Rate');

        $this->actingAs($user)
            ->get(route('company.sites.create'))
            ->assertOk()
            ->assertSee('Nearby Store')
            ->assertSee('Estimated Budget')
            ->assertSee('Contact Person');

        $this->actingAs($user)->get(route('company.materials.create'))->assertOk()->assertSee('Add Material');
        $this->actingAs($user)->get(route('company.customers.create'))->assertOk()->assertSee('Tax / TIN Number');
        $this->actingAs($user)->get(route('company.suppliers.create'))->assertOk()->assertSee('Supplier Type');
    }
}
