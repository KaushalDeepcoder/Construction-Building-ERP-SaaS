<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\PlanModule;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Wastage;
use App\Models\WastageItem;
use App\Services\CompanyContext;
use App\Services\Erp\OrderWorkflowService;
use App\Services\Erp\PurchaseReceivingService;
use App\Services\Erp\SiteStockService;
use App\Services\Erp\WastageReturnService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseCInventoryOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function setupTenantCompany(): array
    {
        $tenant = Tenant::create(['name' => 'OpTenant', 'slug' => 'opt', 'code' => 'OPT', 'email' => 'opt@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-c', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        foreach (['sites', 'customers', 'suppliers', 'products', 'warehouses', 'inventory', 'purchases', 'sales', 'accounting', 'reports'] as $m) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $m, 'is_enabled' => true]);
        }
        Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active', 'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create(['tenant_id' => $tenant->id, 'is_super_admin' => false, 'name' => 'Op User', 'email' => 'op@test.com', 'password' => Hash::make('Secret@123'), 'status' => 'active']);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $company = Company::create(['tenant_id' => $tenant->id, 'name' => 'Op Co', 'slug' => 'op-co', 'code' => 'OPC', 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($company->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($company);

        $cat = Category::create(['name' => 'Materials', 'slug' => 'materials', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Bag', 'short_name' => 'bag', 'is_active' => true]);
        $wh = Warehouse::create(['code' => 'WH-1', 'name' => 'Main Warehouse', 'is_active' => true]);
        $customer = Customer::create(['code' => 'CUS-1', 'name' => 'Client One', 'is_active' => true]);
        $site = Site::create(['code' => 'SITE-1', 'name' => 'Site One', 'customer_id' => $customer->id, 'estimated_budget' => 100000, 'status' => 'active']);
        $sup = Supplier::create(['code' => 'SUP-1', 'name' => 'Sup One', 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'sku' => 'CEM-1',
            'name' => 'Cement',
            'purchase_unit' => 'pallet',
            'conversion_rate' => 50,
            'store' => 'hardware_store',
            'purchase_price' => 400,
            'selling_price' => 10,
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        return [$tenant, $company, $user, $wh, $site, $sup, $prod];
    }

    public function test_purchase_receiving_unit_conversion_and_duplicate_guard(): void
    {
        [$tenant, $company, $user, $wh, $site, $sup, $prod] = $this->setupTenantCompany();

        $purchase = Purchase::create([
            'reference_no' => 'PO-001',
            'supplier_id' => $sup->id,
            'warehouse_id' => $wh->id,
            'site_id' => $site->id,
            'purchase_date' => now()->toDateString(),
            'subtotal' => 800,
            'tax_amount' => 120,
            'total_amount' => 920,
            'status' => 'draft',
        ]);
        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $prod->id,
            'quantity' => 2, // 2 pallets * 50 = 100 bags
            'unit_price' => 400,
            'line_total' => 800,
            'stock_location' => 'hardware_store',
        ]);

        $receiving = app(PurchaseReceivingService::class);
        $receiving->receive($purchase, $user->id);
        // Calling receive again must NOT duplicate stock!
        $receiving->receive($purchase, $user->id);

        $balance = app(SiteStockService::class)->balance($site->id, $prod->id, 'hardware_store');
        $this->assertEquals(100.0, $balance);
    }

    public function test_order_approval_deduction_rejection_restore_and_wastage_return_idempotency(): void
    {
        [$tenant, $company, $user, $wh, $site, $sup, $prod] = $this->setupTenantCompany();
        app(SiteStockService::class)->change($site->id, $prod->id, 100, 'in', 'hardware_store', (object) ['id' => 999], $user->id, 'Initial stock');

        // Create Order via HTTP
        $this->actingAs($user)
            ->post(route('company.orders.store'), [
                'site_id' => $site->id,
                'customer_id' => $site->customer_id,
                'items' => [
                    ['product_id' => $prod->id, 'warehouse_id' => $wh->id, 'quantity' => 30, 'unit_price' => 10, 'deduction_store' => 'hardware_store'],
                ],
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();

        // Approve order -> deducts 30 -> balance 70
        $workflow = app(OrderWorkflowService::class);
        $workflow->approve($order, $user->id);
        // Second approve call -> duplicate guard keeps balance 70
        $workflow->approve($order, $user->id);
        $this->assertEquals(70.0, app(SiteStockService::class)->balance($site->id, $prod->id, 'hardware_store'));

        // Wastage of 5 -> balance 65 (idempotent on re-approve)
        $wastage = Wastage::create([
            'type' => 'store_wastage',
            'warehouse_id' => $wh->id,
            'site_id' => $site->id,
            'product_id' => $prod->id,
            'quantity' => 5,
            'wastage_date' => now()->toDateString(),
            'status' => 'pending',
        ]);
        WastageItem::create([
            'wastage_id' => $wastage->id,
            'product_id' => $prod->id,
            'quantity' => 5,
            'wastage_qty' => 5,
            'adjust_stock' => true,
            'stock_location' => 'hardware_store',
        ]);

        $wr = app(WastageReturnService::class);
        $wr->approveWastage($wastage, $user->id);
        $this->assertEquals(65.0, app(SiteStockService::class)->balance($site->id, $prod->id, 'hardware_store'));

        // Return of 10 -> balance 75
        $ret = OrderReturn::create([
            'order_id' => $order->id,
            'site_id' => $site->id,
            'warehouse_id' => $wh->id,
            'type' => 'site_return',
            'date' => now()->toDateString(),
            'status' => 'pending',
        ]);
        OrderReturnItem::create([
            'order_return_id' => $ret->id,
            'order_id' => $order->id,
            'product_id' => $prod->id,
            'ordered_quantity' => 30,
            'return_quantity' => 10,
            'adjust_stock' => true,
            'stock_location' => 'hardware_store',
        ]);

        $wr->approveReturn($ret, $user->id);
        $this->assertEquals(75.0, app(SiteStockService::class)->balance($site->id, $prod->id, 'hardware_store'));

        // Reject order -> restores 30 -> balance 105
        $workflow->reject($order, 'Cancelled by site', $user->id);
        $this->assertEquals(105.0, app(SiteStockService::class)->balance($site->id, $prod->id, 'hardware_store'));

        // Sales Invoice creation & confirmation
        $this->actingAs($user)
            ->post(route('company.invoices.store'), [
                'site_order_id' => $order->id,
                'invoice_date' => now()->toDateString(),
                'items' => [
                    ['product_id' => $prod->id, 'description' => 'Cement', 'quantity' => 10, 'unit_price' => 10, 'vat_percent' => 15],
                ],
            ])
            ->assertRedirect();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertEquals(115.0, (float) $invoice->grand_total);
        $this->actingAs($user)->post(route('company.invoices.confirm', $invoice))->assertRedirect();
        $this->assertEquals('confirmed', $invoice->fresh()->status);
    }
}
