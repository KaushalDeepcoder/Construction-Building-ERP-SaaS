<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9ErpWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_transfer_rollback_on_insufficient_stock_and_reports(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'ERP Pro',
            'slug' => 'erp-pro-9',
            'monthly_price' => 199,
            'yearly_price' => 1990,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        foreach (array_keys(config('saas.modules')) as $mod) {
            $plan->modules()->create(['module_key' => $mod, 'is_enabled' => true]);
        }

        $provisioning = app(TenantProvisioningService::class);
        $tenantA = $provisioning->createTenant([
            'name' => 'Workflow A',
            'email' => 'a@wf.test',
            'status' => 'active',
            'admin_name' => 'Admin A',
            'admin_email' => 'admin.a@wf.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);
        $tenantB = $provisioning->createTenant([
            'name' => 'Workflow B',
            'email' => 'b@wf.test',
            'status' => 'active',
            'admin_name' => 'Admin B',
            'admin_email' => 'admin.b@wf.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $adminA = $tenantA->users()->firstOrFail();

        $siteA = Site::create(['tenant_id' => $tenantA->id, 'code' => 'SA-1', 'name' => 'Bridge Project', 'estimated_budget' => 50000, 'status' => 'active']);
        $wh1 = Warehouse::create(['tenant_id' => $tenantA->id, 'code' => 'WH-1', 'name' => 'Central Yard']);
        $wh2 = Warehouse::create(['tenant_id' => $tenantA->id, 'code' => 'WH-2', 'name' => 'Bridge Store', 'site_id' => $siteA->id]);
        $whB = Warehouse::create(['tenant_id' => $tenantB->id, 'code' => 'WH-B', 'name' => 'Other Tenant Yard']);

        $product = Product::create(['tenant_id' => $tenantA->id, 'sku' => 'SAND-1', 'name' => 'River Sand', 'purchase_price' => 40, 'selling_price' => 60, 'reorder_level' => 5]);
        $supplier = Supplier::create(['tenant_id' => $tenantA->id, 'code' => 'SUP-9', 'name' => 'Sand Quarry']);
        $customer = Customer::create(['tenant_id' => $tenantA->id, 'code' => 'CUS-9', 'name' => 'Infra Client']);

        $this->actingAs($adminA);

        // Purchase 50 units into WH-1
        $this->post('/app/purchases', [
            'reference_no' => 'PO-901',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $wh1->id,
            'site_id' => $siteA->id,
            'product_id' => $product->id,
            'quantity' => 50,
            'unit_price' => 40,
            'purchase_date' => date('Y-m-d'),
        ])->assertRedirect();

        // Transfer 20 units WH-1 -> WH-2
        $this->post('/app/warehouse-transfers', [
            'reference_no' => 'TRF-901',
            'from_warehouse_id' => $wh1->id,
            'to_warehouse_id' => $wh2->id,
            'product_id' => $product->id,
            'quantity' => 20,
            'transfer_date' => date('Y-m-d'),
        ])->assertRedirect();

        $this->assertEquals(30, (float) InventoryStock::withoutTenantScope()->where('warehouse_id', $wh1->id)->value('quantity'));
        $this->assertEquals(20, (float) InventoryStock::withoutTenantScope()->where('warehouse_id', $wh2->id)->value('quantity'));

        // Attempt transfer of 100 units (> 30) -> fails & rolls back
        $this->post('/app/warehouse-transfers', [
            'reference_no' => 'TRF-902',
            'from_warehouse_id' => $wh1->id,
            'to_warehouse_id' => $wh2->id,
            'product_id' => $product->id,
            'quantity' => 100,
            'transfer_date' => date('Y-m-d'),
        ])->assertSessionHasErrors('stock');
        $this->assertEquals(30, (float) InventoryStock::withoutTenantScope()->where('warehouse_id', $wh1->id)->value('quantity'));

        // Cross-tenant warehouse transfer blocked by validation
        $this->post('/app/warehouse-transfers', [
            'reference_no' => 'TRF-903',
            'from_warehouse_id' => $wh1->id,
            'to_warehouse_id' => $whB->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'transfer_date' => date('Y-m-d'),
        ])->assertSessionHasErrors('to_warehouse_id');

        // Attempt sale > available stock -> rolls back customer balance
        $this->post('/app/sales', [
            'reference_no' => 'SAL-901',
            'customer_id' => $customer->id,
            'warehouse_id' => $wh2->id,
            'product_id' => $product->id,
            'quantity' => 50,
            'unit_price' => 60,
            'sale_date' => date('Y-m-d'),
        ])->assertSessionHasErrors('stock');
        $this->assertEquals(0, (float) $customer->fresh()->current_balance);

        // Reports show site-wise product procurement and customer summary
        $this->get('/app/reports')
            ->assertStatus(200)
            ->assertSee('Bridge Project')
            ->assertSee('River Sand')
            ->assertSee('Infra Client');
    }
}
