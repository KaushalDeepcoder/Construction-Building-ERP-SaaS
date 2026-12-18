<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\OrderItem;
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
use App\Services\Erp\ErpReportService;
use App\Services\Erp\StockLedgerService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseEReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_erp_reports_match_source_transactions_and_respect_company_isolation(): void
    {
        $tenant = Tenant::create(['name' => 'RepTenant', 'slug' => 'rept', 'code' => 'REP', 'email' => 'rep@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-e', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'reports', 'is_enabled' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active', 'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create(['tenant_id' => $tenant->id, 'is_super_admin' => false, 'name' => 'Rep User', 'email' => 'rep@test.com', 'password' => Hash::make('Secret@123'), 'status' => 'active']);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $companyA = Company::create(['tenant_id' => $tenant->id, 'name' => 'Rep Co A', 'slug' => 'rep-a', 'code' => 'RA', 'status' => 'active', 'is_default' => true]);
        $companyB = Company::create(['tenant_id' => $tenant->id, 'name' => 'Rep Co B', 'slug' => 'rep-b', 'code' => 'RB', 'status' => 'active', 'is_default' => false]);
        $user->companies()->attach($companyA->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($companyB->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => false]);

        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($companyA);

        $cat = Category::create(['name' => 'Steel', 'slug' => 'steel', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Kg', 'short_name' => 'kg', 'is_active' => true]);
        $wh = Warehouse::create(['code' => 'WH-R', 'name' => 'Rep WH', 'is_active' => true]);
        $cust = Customer::create(['code' => 'CR-1', 'name' => 'Cust Rep', 'is_active' => true]);
        $site = Site::create(['code' => 'SR-1', 'name' => 'Site Rep', 'customer_id' => $cust->id, 'estimated_budget' => 10000, 'status' => 'active']);
        $sup = Supplier::create(['code' => 'SUP-R', 'name' => 'Sup Rep', 'is_active' => true]);
        $prod = Product::create(['category_id' => $cat->id, 'unit_id' => $unit->id, 'sku' => 'STL-1', 'name' => 'Rebar', 'purchase_price' => 50, 'selling_price' => 70, 'reorder_level' => 10, 'low_stock_threshold' => 20, 'is_active' => true]);

        // Stock: 15 (triggers low stock since 15 <= 20)
        app(StockLedgerService::class)->adjustStock($prod->id, 15, 'in', $wh->id, null, 'Init', null, 'Init', 'main', $user->id);

        // Purchase: 2000
        $p = Purchase::create(['reference_no' => 'PR-1', 'supplier_id' => $sup->id, 'warehouse_id' => $wh->id, 'site_id' => $site->id, 'purchase_date' => now()->toDateString(), 'subtotal' => 2000, 'tax_amount' => 0, 'total_amount' => 2000, 'status' => 'received']);
        PurchaseItem::create(['purchase_id' => $p->id, 'product_id' => $prod->id, 'quantity' => 40, 'unit_price' => 50, 'line_total' => 2000]);

        // Order: 25 units, grand_total 1750
        $order = Order::create(['order_number' => 'ORD-R1', 'site_id' => $site->id, 'customer_id' => $cust->id, 'status' => 'approved', 'grand_total' => 1750]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $prod->id, 'quantity' => 25, 'unit_price' => 70, 'line_total' => 1750]);

        // Return: 5 units (net site usage = 25 - 5 = 20)
        $ret = OrderReturn::create(['order_id' => $order->id, 'site_id' => $site->id, 'type' => 'site_return', 'date' => now()->toDateString(), 'status' => 'approved']);
        OrderReturnItem::create(['order_return_id' => $ret->id, 'order_id' => $order->id, 'product_id' => $prod->id, 'ordered_quantity' => 25, 'return_quantity' => 5, 'adjust_stock' => true]);

        // Wastage: 3 units
        $w = Wastage::create(['type' => 'site_wastage', 'warehouse_id' => $wh->id, 'site_id' => $site->id, 'product_id' => $prod->id, 'quantity' => 3, 'wastage_date' => now()->toDateString(), 'status' => 'approved']);
        WastageItem::create(['wastage_id' => $w->id, 'product_id' => $prod->id, 'quantity' => 3, 'wastage_qty' => 3, 'adjust_stock' => true]);

        // Confirmed Invoice (1000) & Customer Receipt (600) -> Outstanding = 400
        SalesInvoice::create(['customer_id' => $cust->id, 'number' => 'INV-R1', 'status' => 'confirmed', 'invoice_date' => now()->toDateString(), 'grand_total' => 1000]);
        FinancePayment::create(['kind' => FinancePayment::KIND_CUSTOMER_RECEIPT, 'number' => 'RCPT/2026/0001', 'payment_date' => now()->toDateString(), 'status' => 'confirmed', 'customer_id' => $cust->id, 'amount' => 600]);

        // Site Expense (500) -> P&L = 10000 - (2000 + 1750 + 500) = 5750
        Expense::create(['site_id' => $site->id, 'category' => 'Fuel', 'title' => 'Diesel', 'amount' => 500, 'currency' => 'USD', 'exchange_rate' => 1, 'default_amount' => 500, 'base_currency_amount' => 500, 'expense_date' => now()->toDateString(), 'payment_method' => 'cash']);

        $svc = app(ErpReportService::class);
        $this->assertEquals(1, $svc->stockReport(['only_low' => true])->total());
        $this->assertEquals(1, $svc->dailyOrdersReport(now()->toDateString(), now()->toDateString())->total());
        $this->assertEquals(3.0, (float) $svc->wastageAndReturnReport()['wastages']->first()->total_wastage_qty);
        $this->assertEquals(5.0, (float) $svc->wastageAndReturnReport()['returns']->first()->total_return_qty);
        $this->assertEquals(25.0, (float) $svc->siteWiseReport()->first()->total_quantity);
        $this->assertEquals(20.0, (float) $svc->siteProductsReport($site->id)->first()['net_usage_qty']);
        $this->assertEquals(25.0, (float) $svc->mostOrderedMaterialReport()->first()->total_ordered_qty);
        $this->assertEquals(2000.0, (float) $svc->supplierPurchaseReport()->first()->total_amount);
        $this->assertEquals(400.0, (float) $svc->customerWiseReport()->first()['outstanding']);
        $this->assertEquals(5750.0, (float) $svc->siteBudgetProfitLoss()->first()['profit_loss']);

        // HTTP endpoint check
        $this->actingAs($user)->get(route('company.reports.profit-loss'))->assertOk();

        // Company B isolation
        app(CompanyContext::class)->setCompany($companyB);
        $this->assertCount(0, $svc->siteBudgetProfitLoss());
        $this->assertCount(0, $svc->customerWiseReport());
    }
}
