<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8BatchBTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_erp_transactions_finance_budgets_statements_and_reports(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Full ERP',
            'slug' => 'full-erp-8b',
            'monthly_price' => 199,
            'yearly_price' => 1990,
            'trial_days' => 14,
            'is_active' => true,
        ]);
        foreach (array_keys(config('saas.modules')) as $mod) {
            $plan->modules()->create(['module_key' => $mod, 'is_enabled' => true]);
        }

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'name' => 'ERP Builders',
            'email' => 'erp@builders.test',
            'status' => 'active',
            'admin_name' => 'ERP Admin',
            'admin_email' => 'admin@erpbuilders.test',
            'admin_password' => 'Secret@123',
            'plan_id' => $plan->id,
            'billing_cycle' => 'trial',
        ]);

        $admin = $tenant->users()->firstOrFail();
        $this->actingAs($admin);

        // Setup masters
        $site = Site::create(['tenant_id' => $tenant->id, 'code' => 'S1', 'name' => 'Site One', 'estimated_budget' => 100000, 'status' => 'active']);
        $customer = Customer::create(['tenant_id' => $tenant->id, 'code' => 'C1', 'name' => 'Client A']);
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'code' => 'SUP1', 'name' => 'Vendor A']);
        $warehouse = Warehouse::create(['tenant_id' => $tenant->id, 'code' => 'W1', 'name' => 'Main Yard', 'site_id' => $site->id]);
        $product = Product::create(['tenant_id' => $tenant->id, 'sku' => 'STEEL-1', 'name' => 'TMT Steel', 'purchase_price' => 50, 'selling_price' => 70, 'reorder_level' => 5]);

        // Accounts & Bank Accounts
        $this->post('/app/accounts', ['code' => 'ACC-500', 'name' => 'Site Labor', 'type' => 'expense', 'opening_balance' => 0])->assertRedirect();
        $this->post('/app/bank-accounts', ['bank_name' => 'HDFC', 'account_name' => 'Main Ops', 'account_number' => '111222333', 'opening_balance' => 50000])->assertRedirect();
        $bank = BankAccount::withoutTenantScope()->where('tenant_id', $tenant->id)->firstOrFail();

        // Site Budget
        $this->post('/app/site-budgets', ['site_id' => $site->id, 'cost_head' => 'Labor', 'allocated_amount' => 10000])->assertRedirect();

        // Purchase 100 units @ 50 = 5000
        $this->post('/app/purchases', [
            'reference_no' => 'PO-001',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'site_id' => $site->id,
            'product_id' => $product->id,
            'quantity' => 100,
            'unit_price' => 50,
            'purchase_date' => date('Y-m-d'),
        ])->assertRedirect();

        $stock = InventoryStock::withoutTenantScope()->where('warehouse_id', $warehouse->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertEquals(100, (float) $stock->quantity);
        $this->assertEquals(5000, (float) $supplier->fresh()->current_balance);

        // Purchase Return 10 units @ 50 = 500 (stock -> 90, supplier bal -> 4500)
        $this->post('/app/purchase-returns', [
            'reference_no' => 'PR-001',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_price' => 50,
            'return_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(90, (float) $stock->fresh()->quantity);
        $this->assertEquals(4500, (float) $supplier->fresh()->current_balance);

        // Sale 30 units @ 70 = 2100 (stock -> 60, customer bal -> 2100)
        $this->post('/app/sales', [
            'reference_no' => 'INV-001',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'site_id' => $site->id,
            'product_id' => $product->id,
            'quantity' => 30,
            'unit_price' => 70,
            'sale_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(60, (float) $stock->fresh()->quantity);
        $this->assertEquals(2100, (float) $customer->fresh()->current_balance);

        // Sale Return 5 units @ 70 = 350 (stock -> 65, customer bal -> 1750)
        $this->post('/app/sale-returns', [
            'reference_no' => 'SR-001',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 70,
            'return_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(65, (float) $stock->fresh()->quantity);
        $this->assertEquals(1750, (float) $customer->fresh()->current_balance);

        // Wastage 5 units (stock -> 60, cost = 5 * 50 = 250)
        $this->post('/app/wastage', [
            'warehouse_id' => $warehouse->id,
            'site_id' => $site->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'wastage_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(60, (float) $stock->fresh()->quantity);

        // Expense 1000 against Labor & Bank (bank -> 49000, budget spent -> 1000)
        $this->post('/app/expenses', [
            'site_id' => $site->id,
            'bank_account_id' => $bank->id,
            'category' => 'Labor',
            'title' => 'Masonry Wages',
            'amount' => 1000,
            'expense_date' => date('Y-m-d'),
        ])->assertRedirect();
        $this->assertEquals(49000, (float) $bank->fresh()->current_balance);
        $budget = SiteBudget::withoutTenantScope()->where('site_id', $site->id)->firstOrFail();
        $this->assertEquals(1000, (float) $budget->spent_amount);

        // Customer Payment 750 -> Bank (customer bal -> 1000, bank -> 49750)
        $this->post('/app/payments', [
            'reference_no' => 'PAY-001',
            'party_type' => 'customer',
            'customer_id' => $customer->id,
            'bank_account_id' => $bank->id,
            'amount' => 750,
            'payment_date' => date('Y-m-d'),
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();
        $this->assertEquals(1000, (float) $customer->fresh()->current_balance);
        $this->assertEquals(49750, (float) $bank->fresh()->current_balance);

        // Statements & Reports
        $this->get('/app/statements/customers')->assertStatus(200)->assertSee('Client A');
        $this->get('/app/statements/suppliers')->assertStatus(200)->assertSee('Vendor A');
        $this->get('/app/reports')->assertStatus(200)->assertSee('Site One');
    }
}
