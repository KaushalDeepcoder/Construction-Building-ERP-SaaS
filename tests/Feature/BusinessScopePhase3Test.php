<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Company;
use App\Models\CompanyCurrency;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\Permission;
use App\Models\PlanModule;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Authorization\PermissionCatalogService;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\Erp\CashInHandService;
use App\Services\Erp\FinancePaymentService;
use App\Services\Erp\SiteBudgetProfitLossService;
use App\Services\Erp\SiteFinanceService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BusinessScopePhase3Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private User $admin;

    private ExpenseCategory $fuel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Budget Tenant', 'slug' => 'budget', 'code' => 'BDG', 'email' => 'budget@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-budget', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        foreach (['sites', 'customers', 'suppliers', 'purchases', 'sales', 'expenses', 'accounting', 'payments', 'budgets', 'reports'] as $module) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $module, 'is_enabled' => true]);
        }
        Subscription::create([
            'tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active',
            'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);
        $this->company = Company::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Budget Co', 'slug' => 'budget-co', 'code' => 'BCO',
            'status' => 'active', 'is_default' => true, 'default_currency_code' => 'USD',
        ]);

        $adminRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $this->admin = $this->makeUser('admin@budget.test', $adminRole);

        app(TenantContext::class)->setTenant($this->tenant);
        app(CompanyContext::class)->setCompany($this->company);

        $currencies = app(CurrencyService::class);
        $currencies->ensureCompanyHasDefaultCurrency($this->company, 'USD');
        $currencies->enableCurrency($this->company, Currency::query()->where('code', 'EUR')->firstOrFail()->id, 1.1);

        $this->fuel = ExpenseCategory::create(['name' => 'Fuel', 'is_active' => true]);
    }

    private function makeUser(string $email, Role $role): User
    {
        $user = User::create([
            'tenant_id' => $this->tenant->id, 'is_super_admin' => false, 'name' => $email,
            'email' => $email, 'password' => Hash::make('Secret@123'), 'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $this->tenant->id, 'created_at' => now()]);
        $user->tenants()->attach($this->tenant->id, ['role_id' => $role->id, 'status' => 'active', 'is_default' => true]);
        $user->companies()->attach($this->company->id, ['tenant_id' => $this->tenant->id, 'role_id' => $role->id, 'status' => 'active', 'is_default' => true]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sitePayload(array $overrides = []): array
    {
        return $overrides + ['code' => 'S-1', 'name' => 'Harbor Tower', 'estimated_budget' => 1000, 'budget_currency_code' => 'USD', 'status' => 'active'];
    }

    private function addHead(Site $site, array $values): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('company.site-budgets.store'), $values + ['site_id' => $site->id]);
    }

    public function test_foreign_currency_budget_locks_its_rate_and_feeds_profit_loss(): void
    {
        $this->actingAs($this->admin)->post(route('company.sites.store'), $this->sitePayload([
            'estimated_budget' => 10000, 'budget_currency_code' => 'EUR',
        ]))->assertSessionHasNoErrors();
        $site = Site::query()->sole();
        $this->assertSame(11000.0, $site->budgetBaseAmount());

        CompanyCurrency::query()->whereHas('currency', fn ($q) => $q->where('code', 'EUR'))->update(['exchange_rate' => 1.25]);

        $this->actingAs($this->admin)->put(route('company.sites.update', $site), $this->sitePayload([
            'estimated_budget' => 10000, 'budget_currency_code' => 'EUR',
        ]))->assertSessionHasNoErrors();
        $this->assertSame(11000.0, $site->fresh()->budgetBaseAmount());

        $this->actingAs($this->admin)->put(route('company.sites.update', $site), $this->sitePayload([
            'estimated_budget' => 10000, 'budget_currency_code' => 'EUR', 'budget_exchange_rate' => 1.2,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(12000.0, $site->fresh()->budgetBaseAmount());

        $report = app(SiteBudgetProfitLossService::class)->report(Carbon::create(2026, 1, 1), Carbon::create(2026, 12, 31));
        $this->assertSame(12000.0, $report['sites'][0]['budget']);
    }

    public function test_cost_head_allocations_stay_within_the_site_budget(): void
    {
        $this->actingAs($this->admin)->post(route('company.sites.store'), $this->sitePayload())->assertSessionHasNoErrors();
        $site = Site::query()->sole();

        $this->addHead($site, ['head_type' => SiteBudget::HEAD_EXPENSE, 'expense_category_id' => $this->fuel->id, 'allocated_amount' => 600])->assertSessionHasNoErrors();
        $this->addHead($site, ['head_type' => SiteBudget::HEAD_MATERIALS, 'allocated_amount' => 500])->assertSessionHasErrors('allocated_amount');
        $this->addHead($site, ['head_type' => SiteBudget::HEAD_MATERIALS, 'allocated_amount' => 400])->assertSessionHasNoErrors();
        $this->addHead($site, ['head_type' => SiteBudget::HEAD_EXPENSE, 'expense_category_id' => $this->fuel->id, 'allocated_amount' => 1])->assertSessionHasErrors('expense_category_id');
        $this->addHead($site, ['head_type' => SiteBudget::HEAD_EXPENSE, 'allocated_amount' => 1])->assertSessionHasErrors('expense_category_id');

        $fuelHead = SiteBudget::query()->where('head_type', SiteBudget::HEAD_EXPENSE)->sole();
        $this->assertSame('Fuel', $fuelHead->cost_head);
        $this->actingAs($this->admin)->put(route('company.site-budgets.update', $fuelHead), [
            'head_type' => SiteBudget::HEAD_EXPENSE, 'expense_category_id' => $this->fuel->id, 'allocated_amount' => 700,
        ])->assertSessionHasErrors('allocated_amount');
        $this->actingAs($this->admin)->put(route('company.site-budgets.update', $fuelHead), [
            'head_type' => SiteBudget::HEAD_EXPENSE, 'expense_category_id' => $this->fuel->id, 'allocated_amount' => 550,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put(route('company.sites.update', $site), $this->sitePayload(['estimated_budget' => 900]))
            ->assertSessionHasErrors('estimated_budget');
        $this->assertSame(1000.0, $site->fresh()->budgetBaseAmount());
        $this->actingAs($this->admin)->put(route('company.sites.update', $site), $this->sitePayload(['estimated_budget' => 950]))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->delete(route('company.site-budgets.destroy', $fuelHead))->assertSessionHasNoErrors();
        $this->assertSame(400.0, (float) SiteBudget::query()->sum('allocated_amount'));
    }

    public function test_site_overview_and_cost_heads_come_from_source_documents(): void
    {
        $customer = Customer::create(['code' => 'C-1', 'name' => 'Owner Ltd', 'is_active' => true]);
        $supplier = Supplier::create(['code' => 'S-1', 'name' => 'Steel Co', 'is_active' => true]);
        $bank = BankAccount::create(['bank_name' => 'Main Bank', 'account_name' => 'Ops', 'account_number' => '01', 'opening_balance' => 10000, 'current_balance' => 10000, 'is_active' => true]);
        $site = Site::create(['code' => 'S-1', 'name' => 'Harbor Tower', 'customer_id' => $customer->id, 'estimated_budget' => 5000, 'budget_currency_code' => 'USD', 'status' => 'active']);
        $site->customers()->attach($customer->id, ['tenant_id' => $this->tenant->id, 'company_id' => $this->company->id]);

        $this->addHead($site, ['head_type' => SiteBudget::HEAD_EXPENSE, 'expense_category_id' => $this->fuel->id, 'allocated_amount' => 1000])->assertSessionHasNoErrors();
        $this->addHead($site, ['head_type' => SiteBudget::HEAD_MATERIALS, 'allocated_amount' => 3000])->assertSessionHasNoErrors();

        Expense::create(['site_id' => $site->id, 'expense_category_id' => $this->fuel->id, 'category' => 'Fuel', 'title' => 'Diesel', 'amount' => 300, 'base_currency_amount' => 300, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);
        Expense::create(['site_id' => $site->id, 'category' => 'Misc', 'title' => 'Tea', 'amount' => 50, 'base_currency_amount' => 50, 'expense_date' => '2026-03-02', 'payment_method' => 'cash']);

        $purchase = Purchase::create(['reference_no' => 'PO-1', 'supplier_id' => $supplier->id, 'site_id' => $site->id, 'purchase_date' => '2026-03-03', 'status' => 'received', 'total_amount' => 2000]);
        $order = Order::create(['order_number' => 'ORD-1', 'site_id' => $site->id, 'customer_id' => $customer->id, 'status' => 'approved', 'grand_total' => 1500]);
        $order->forceFill(['created_at' => Carbon::parse('2026-03-04 10:00:00')])->save();

        $payments = app(FinancePaymentService::class);
        $payments->confirm($payments->save(FinancePayment::KIND_SUPPLIER_PAYMENT, [
            'payment_date' => '2026-03-05', 'method' => 'bank', 'amount' => 500, 'bank_account_id' => $bank->id,
            'supplier_id' => $supplier->id, 'product_purchase_id' => $purchase->id,
        ]));
        $payments->confirm($payments->save(FinancePayment::KIND_CUSTOMER_RECEIPT, [
            'payment_date' => '2026-03-06', 'method' => 'bank', 'amount' => 600, 'bank_account_id' => $bank->id,
            'customer_id' => $customer->id, 'order_id' => $order->id,
        ]));

        $cash = app(CashInHandService::class);
        $cash->allocate($cash->holderFor($this->admin->id, $site->id), 200, '2026-03-07', null, null, $this->admin->id);

        $finance = app(SiteFinanceService::class);
        $summary = $finance->overview([$site->id])[$site->id];
        $this->assertSame(5000.0, $summary['budget']);
        $this->assertSame(4000.0, $summary['allocated']);
        $this->assertSame(2000.0, $summary['purchases']);
        $this->assertSame(1500.0, $summary['direct_orders']);
        $this->assertSame(350.0, $summary['expenses']);
        $this->assertSame(3850.0, $summary['spent']);
        $this->assertSame(1150.0, $summary['remaining']);
        $this->assertSame(1500.0, $summary['billed']);
        $this->assertSame(600.0, $summary['received']);
        $this->assertSame(900.0, $summary['receivable']);
        $this->assertSame(2000.0, $summary['supplier_billed']);
        $this->assertSame(500.0, $summary['supplier_paid']);
        $this->assertSame(1500.0, $summary['payable']);
        $this->assertSame(200.0, $summary['cash_given']);
        $this->assertSame(200.0, $summary['cash_held']);

        $heads = collect($finance->costHeads($site, $summary))->keyBy('label');
        $this->assertSame(300.0, $heads['Fuel']['actual']);
        $this->assertSame(700.0, $heads['Fuel']['remaining']);
        $this->assertSame(3500.0, $heads['Materials']['actual']);
        $this->assertSame(-500.0, $heads['Materials']['remaining']);
        $this->assertSame(50.0, $heads['Not in any cost head']['actual']);

        $this->actingAs($this->admin)->get(route('company.sites.show', $site))
            ->assertOk()->assertSee('Cost heads')->assertSee('Not in any cost head')->assertSee('3,850.00');
        $this->actingAs($this->admin)->get(route('company.site-budgets.index'))
            ->assertOk()->assertSee('Harbor Tower')->assertSee('1,150.00 left');
    }

    public function test_site_manager_can_only_budget_their_own_sites(): void
    {
        $siteA = Site::create(['code' => 'SA', 'name' => 'Alpha', 'estimated_budget' => 1000, 'status' => 'active']);
        $siteB = Site::create(['code' => 'SB', 'name' => 'Bravo', 'estimated_budget' => 1000, 'status' => 'active']);
        $headB = SiteBudget::create(['site_id' => $siteB->id, 'head_type' => SiteBudget::HEAD_MATERIALS, 'cost_head' => 'Materials', 'allocated_amount' => 100]);

        app(PermissionCatalogService::class)->sync();
        $role = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Site Manager', 'slug' => 'site-manager']);
        $role->permissions()->attach(
            Permission::query()->whereIn('slug', ['sites.view', 'site_budgets.view', 'site_budgets.create', 'site_budgets.edit', 'site_budgets.delete'])->pluck('id')->all(),
            ['created_at' => now()]
        );
        $manager = $this->makeUser('manager@budget.test', $role);
        $manager->assignedSites()->attach($siteA->id, ['tenant_id' => $this->tenant->id, 'company_id' => $this->company->id]);

        $this->actingAs($manager)->get(route('company.site-budgets.index'))->assertOk()->assertSee('Alpha')->assertDontSee('Bravo');
        $this->actingAs($manager)->post(route('company.site-budgets.store'), [
            'site_id' => $siteB->id, 'head_type' => SiteBudget::HEAD_MATERIALS, 'allocated_amount' => 10,
        ])->assertSessionHasErrors('site_id');
        $this->actingAs($manager)->put(route('company.site-budgets.update', $headB), [
            'head_type' => SiteBudget::HEAD_MATERIALS, 'allocated_amount' => 10,
        ])->assertNotFound();
        $this->actingAs($manager)->delete(route('company.site-budgets.destroy', $headB))->assertNotFound();

        $this->assertSame(1, SiteBudget::query()->count());
    }
}
