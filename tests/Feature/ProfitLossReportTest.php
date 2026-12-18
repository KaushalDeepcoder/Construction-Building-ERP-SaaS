<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlanModule;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\Erp\SiteBudgetProfitLossService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfitLossReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Tenant, 1: Company, 2: User, 3: Site, 4: Product, 5: Warehouse, 6: Supplier, 7: Customer}
     */
    private function seedCompany(): array
    {
        $tenant = Tenant::create(['name' => 'PL Tenant', 'slug' => 'plt', 'code' => 'PLT', 'email' => 'pl@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-pl', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        PlanModule::create(['plan_id' => $plan->id, 'module_key' => 'reports', 'is_enabled' => true]);
        Subscription::create([
            'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active',
            'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);

        $role = Role::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $user = User::create([
            'tenant_id' => $tenant->id, 'is_super_admin' => false, 'name' => 'PL User',
            'email' => 'pl@test.com', 'password' => Hash::make('Secret@123'), 'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        $company = Company::create([
            'tenant_id' => $tenant->id, 'name' => 'PL Co', 'slug' => 'pl-co', 'code' => 'PLC',
            'status' => 'active', 'is_default' => true, 'default_currency_code' => 'USD',
        ]);
        $user->companies()->attach($company->id, ['tenant_id' => $tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($company);

        $cust = Customer::create(['code' => 'C-PL', 'name' => 'Customer PL', 'is_active' => true]);
        $site = Site::create([
            'code' => 'S-PL', 'name' => 'Site PL', 'customer_id' => $cust->id,
            'estimated_budget' => 10000, 'status' => 'active',
        ]);
        $sup = Supplier::create(['code' => 'SUP-PL', 'name' => 'Supplier PL', 'is_active' => true]);
        $wh = Warehouse::create(['code' => 'WH-PL', 'name' => 'WH PL', 'is_active' => true]);
        $prod = Product::create([
            'sku' => 'P-PL', 'name' => 'Material', 'purchase_price' => 50, 'selling_price' => 40,
            'reorder_level' => 1, 'is_active' => true,
        ]);

        return [$tenant, $company, $user, $site, $prod, $wh, $sup, $cust];
    }

    public function test_resolve_order_amount_matches_legacy_priority(): void
    {
        [, , , , $prod] = $this->seedCompany();
        $service = app(SiteBudgetProfitLossService::class);

        $withGrand = new Order(['grand_total' => 1250.50, 'subtotal' => 1000, 'total_vat' => 150]);
        $this->assertSame(1250.50, $service->resolveOrderAmount($withGrand, []));

        $withCharges = new Order([
            'grand_total' => null, 'subtotal' => 200, 'other_charges' => 35, 'total_vat' => 30,
        ]);
        $this->assertSame(265.0, $service->resolveOrderAmount($withCharges, []));

        $order = Order::create([
            'order_number' => 'ORD-ZERO', 'site_id' => Site::query()->value('id'),
            'status' => 'approved', 'grand_total' => 0, 'subtotal' => 0,
        ]);
        $item = new OrderItem([
            'order_id' => $order->id,
            'product_id' => $prod->id,
            'quantity' => 3,
        ]);
        $item->unit_price = null;
        $item->line_total = null;
        $item->setRelation('product', $prod);
        $order->setRelation('items', collect([$item]));
        $this->assertSame(120.0, $service->resolveOrderAmount($order, []));
    }

    public function test_site_budget_profit_loss_formula_and_currency_conversion(): void
    {
        [, , , $site, $prod, $wh, $sup] = $this->seedCompany();
        $cat = ExpenseCategory::create(['name' => 'Fuel', 'is_active' => true]);

        // Purchase in FC at rate 2 → 1000 * 2 = 2000 default
        $purchase = Purchase::create([
            'reference_no' => 'PR-FX', 'supplier_id' => $sup->id, 'warehouse_id' => $wh->id,
            'site_id' => $site->id, 'purchase_date' => '2026-06-15',
            'subtotal' => 1000, 'tax_amount' => 0, 'total_amount' => 1000,
            'currency' => 'FC', 'exchange_rate' => 2, 'base_currency_amount' => 2000,
            'status' => 'received',
        ]);
        PurchaseItem::create([
            'purchase_id' => $purchase->id, 'product_id' => $prod->id,
            'quantity' => 20, 'unit_price' => 50, 'line_total' => 1000,
        ]);

        Order::create([
            'order_number' => 'ORD-D1', 'site_id' => $site->id, 'status' => 'approved', 'grand_total' => 1750,
        ])->forceFill(['created_at' => Carbon::parse('2026-06-20 10:00:00')])->save();

        // Expense in FC at rate 2 → 250 * 2 = 500 default
        Expense::create([
            'site_id' => $site->id, 'expense_category_id' => $cat->id, 'category' => 'Fuel', 'title' => 'Diesel',
            'amount' => 250, 'currency' => 'FC', 'exchange_rate' => 2, 'default_amount' => 500,
            'base_currency_code' => 'USD', 'base_currency_amount' => 500, 'expense_date' => '2026-06-25',
            'payment_method' => 'bank',
        ]);

        $report = app(SiteBudgetProfitLossService::class)->report(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-12-31'),
            (int) $site->id
        );

        $this->assertSame(10000.0, $report['totals']['budget']);
        $this->assertSame(2000.0, $report['totals']['purchases']);
        $this->assertSame(1750.0, $report['totals']['direct_orders']);
        $this->assertSame(500.0, $report['totals']['expenses']);
        $this->assertSame(4250.0, $report['totals']['total_deductions']);
        $this->assertSame(5750.0, $report['totals']['profit_loss']);
        $this->assertCount(1, $report['details']['purchases']);
        $this->assertCount(1, $report['details']['direct_orders']);
        $this->assertCount(1, $report['details']['expenses']);
    }

    public function test_excludes_orders_converted_from_purchases(): void
    {
        [, , , $site, $prod, $wh, $sup, $cust] = $this->seedCompany();

        $orderFromPurchase = Order::create([
            'order_number' => 'ORD-CONV', 'site_id' => $site->id, 'customer_id' => $cust->id,
            'status' => 'approved', 'grand_total' => 900,
        ]);
        $orderFromPurchase->forceFill(['created_at' => Carbon::parse('2026-03-10 12:00:00')])->save();
        OrderItem::create([
            'order_id' => $orderFromPurchase->id, 'product_id' => $prod->id,
            'quantity' => 1, 'unit_price' => 900, 'line_total' => 900,
        ]);

        Purchase::create([
            'reference_no' => 'PR-CONV', 'supplier_id' => $sup->id, 'warehouse_id' => $wh->id,
            'site_id' => $site->id, 'generated_order_id' => $orderFromPurchase->id,
            'purchase_date' => '2026-03-01', 'subtotal' => 900, 'tax_amount' => 0,
            'total_amount' => 900, 'status' => 'received', 'exchange_rate' => 1,
        ]);

        $direct = Order::create([
            'order_number' => 'ORD-DIRECT', 'site_id' => $site->id, 'status' => 'delivered', 'grand_total' => 100,
        ]);
        $direct->forceFill(['created_at' => Carbon::parse('2026-03-15 12:00:00')])->save();

        $report = app(SiteBudgetProfitLossService::class)->report(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-12-31'),
            (int) $site->id
        );

        $this->assertSame(100.0, $report['totals']['direct_orders']);
        $this->assertSame(900.0, $report['totals']['purchases']);
        $this->assertTrue(collect($report['details']['direct_orders'])->contains(fn ($r) => (int) $r['id'] === (int) $direct->id));
        $this->assertFalse(collect($report['details']['direct_orders'])->contains(fn ($r) => (int) $r['id'] === (int) $orderFromPurchase->id));
    }

    public function test_http_page_and_csv_export(): void
    {
        [, , $user, $site] = $this->seedCompany();

        $this->actingAs($user)
            ->get(route('company.reports.profit-loss', [
                'year' => 2026,
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('Profit & Loss')
            ->assertSee('Site Budget');

        $this->actingAs($user)
            ->get(route('company.reports.profit-loss', ['site_id' => $site->id, 'from' => '2026-01-01', 'to' => '2026-12-31']))
            ->assertRedirect(route('company.reports.profit-loss.show', [
                'site' => $site->id,
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]));

        $this->actingAs($user)
            ->get(route('company.reports.profit-loss.show', [
                'site' => $site->id,
                'year' => 2026,
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee($site->name)
            ->assertSee('Purchases (incl. VAT)')
            ->assertSee('Site Expenses');

        $this->actingAs($user)
            ->get(route('company.reports.profit-loss-export', [
                'format' => 'excel',
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
