<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancePayment;
use App\Models\InvoiceSettlement;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Order;
use App\Models\Permission;
use App\Models\PlanModule;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Authorization\PermissionCatalogService;
use App\Services\CompanyContext;
use App\Services\Erp\FinancePaymentService;
use App\Services\Erp\PartyLedgerService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessScopePhase1Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private User $admin;

    private Customer $customer;

    private Supplier $supplier;

    private Site $siteA;

    private Site $siteB;

    private Product $product;

    private Warehouse $warehouse;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Scope Tenant', 'slug' => 'scope', 'code' => 'SCP', 'email' => 'scope@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-scope', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        foreach (['sites', 'customers', 'suppliers', 'products', 'warehouses', 'inventory', 'purchases', 'sales', 'expenses', 'accounting', 'payments', 'budgets', 'reports'] as $module) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $module, 'is_enabled' => true]);
        }
        Subscription::create([
            'tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active',
            'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);

        $this->company = Company::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Scope Co', 'slug' => 'scope-co', 'code' => 'SCO',
            'status' => 'active', 'is_default' => true, 'default_currency_code' => 'USD',
        ]);

        $adminRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $this->admin = $this->makeUser('admin@scope.test', $adminRole);

        app(TenantContext::class)->setTenant($this->tenant);
        app(CompanyContext::class)->setCompany($this->company);

        $this->customer = Customer::create(['code' => 'C-1', 'name' => 'Linked Customer', 'is_active' => true]);
        $this->supplier = Supplier::create(['code' => 'S-1', 'name' => 'Main Supplier', 'is_active' => true]);
        $this->siteA = Site::create(['code' => 'SA', 'name' => 'Alpha Tower', 'customer_id' => $this->customer->id, 'estimated_budget' => 50000, 'status' => 'active']);
        $this->siteB = Site::create(['code' => 'SB', 'name' => 'Bravo Bridge', 'estimated_budget' => 30000, 'status' => 'active']);
        $this->warehouse = Warehouse::create(['code' => 'WH-1', 'name' => 'Yard', 'is_active' => true]);
        $this->product = Product::create(['sku' => 'CEM', 'name' => 'Cement', 'purchase_price' => 10, 'selling_price' => 12, 'reorder_level' => 1, 'is_active' => true]);
        $this->bank = BankAccount::create([
            'bank_name' => 'Main Bank', 'account_name' => 'Ops', 'account_number' => '0001',
            'opening_balance' => 10000, 'current_balance' => 10000, 'is_active' => true,
        ]);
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

    private function siteManagerAssignedTo(Site $site): User
    {
        app(PermissionCatalogService::class)->sync();
        $role = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Site Manager', 'slug' => 'site-manager']);
        $role->permissions()->attach(
            Permission::query()->whereIn('slug', ['sites.view', 'expenses.view', 'expenses.create'])->pluck('id')->all(),
            ['created_at' => now()]
        );

        $user = $this->makeUser('manager@scope.test', $role);
        $user->assignedSites()->attach($site->id, ['tenant_id' => $this->tenant->id, 'company_id' => $this->company->id]);

        return $user;
    }

    private function approvedOrder(float $total, string $createdAt = '2026-01-10 10:00:00'): Order
    {
        $order = Order::create([
            'order_number' => 'ORD-'.uniqid(), 'site_id' => $this->siteA->id, 'customer_id' => $this->customer->id,
            'status' => 'approved', 'grand_total' => $total,
        ]);
        $order->forceFill(['created_at' => Carbon::parse($createdAt)])->save();

        return $order->fresh();
    }

    public function test_non_admin_only_reaches_assigned_sites(): void
    {
        $manager = $this->siteManagerAssignedTo($this->siteA);
        Expense::create(['site_id' => $this->siteA->id, 'category' => 'Fuel', 'title' => 'Alpha diesel', 'amount' => 10, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);
        Expense::create(['site_id' => $this->siteB->id, 'category' => 'Fuel', 'title' => 'Bravo diesel', 'amount' => 20, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);

        $this->actingAs($manager)->get(route('company.sites.index'))
            ->assertOk()->assertSee('Alpha Tower')->assertDontSee('Bravo Bridge');
        $this->actingAs($manager)->get(route('company.sites.show', $this->siteB))->assertNotFound();
        $this->actingAs($manager)->get(route('company.expenses.index'))
            ->assertOk()->assertSee('Alpha diesel')->assertDontSee('Bravo diesel');

        $this->actingAs($manager)->post(route('company.expenses.store'), [
            'site_id' => $this->siteB->id, 'category' => 'Fuel', 'title' => 'Sneaky', 'amount' => 5,
            'expense_date' => '2026-03-02', 'payment_method' => 'cash',
        ])->assertSessionHasErrors('site_id');
        $this->assertDatabaseMissing('expenses', ['title' => 'Sneaky']);

        $this->actingAs($this->admin)->get(route('company.sites.index'))
            ->assertOk()->assertSee('Alpha Tower')->assertSee('Bravo Bridge');
    }

    public function test_company_scope_hides_other_company_and_ownerless_rows(): void
    {
        $other = Company::create(['tenant_id' => $this->tenant->id, 'name' => 'Other Co', 'slug' => 'other-co', 'code' => 'OTH', 'status' => 'active', 'is_default' => false]);

        $own = Expense::create(['site_id' => $this->siteA->id, 'category' => 'Fuel', 'title' => 'Own', 'amount' => 1, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);
        Expense::create(['company_id' => $other->id, 'category' => 'Fuel', 'title' => 'Foreign', 'amount' => 1, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);
        $orphan = Expense::create(['category' => 'Fuel', 'title' => 'Orphan', 'amount' => 1, 'expense_date' => '2026-03-01', 'payment_method' => 'cash']);
        DB::table('expenses')->where('id', $orphan->id)->update(['company_id' => null]);

        $this->assertSame([$own->id], Expense::query()->pluck('id')->all());
    }

    public function test_rows_created_without_company_context_belong_to_default_company(): void
    {
        app(CompanyContext::class)->clear();

        $site = Site::create(['tenant_id' => $this->tenant->id, 'code' => 'BG', 'name' => 'Background Site', 'status' => 'active']);

        $this->assertSame($this->company->id, (int) $site->company_id);
    }

    public function test_order_requires_a_customer_linked_to_the_site(): void
    {
        $stranger = Customer::create(['code' => 'C-X', 'name' => 'Stranger', 'is_active' => true]);
        $payload = [
            'site_id' => $this->siteA->id,
            'items' => [['product_id' => $this->product->id, 'warehouse_id' => $this->warehouse->id, 'quantity' => 1, 'unit_price' => 10]],
        ];

        $this->actingAs($this->admin)->post(route('company.orders.store'), $payload)->assertSessionHasErrors('customer_id');
        $this->actingAs($this->admin)->post(route('company.orders.store'), $payload + ['customer_id' => $stranger->id])->assertSessionHasErrors('customer_id');
        $this->actingAs($this->admin)->post(route('company.orders.store'), $payload + ['customer_id' => $this->customer->id])->assertSessionHasNoErrors();

        $this->assertSame(1, Order::query()->count());
    }

    public function test_invoice_generated_from_order_is_not_separately_payable(): void
    {
        $order = $this->approvedOrder(1000);
        $invoice = SalesInvoice::create([
            'customer_id' => $this->customer->id, 'site_order_id' => $order->id, 'number' => 'INV-1',
            'status' => 'confirmed', 'invoice_date' => '2026-01-10', 'grand_total' => 1000,
        ]);
        $payments = app(FinancePaymentService::class);

        $open = $payments->openCustomerDocuments($this->customer->id);
        $this->assertSame([$order->id], array_column($open['orders'], 'id'));
        $this->assertSame([], $open['invoices']);
        $this->assertSame(1000.0, app(PartyLedgerService::class)->customerBalance($this->customer->fresh()));

        $this->expectException(ValidationException::class);
        $payments->save(FinancePayment::KIND_CUSTOMER_RECEIPT, [
            'payment_date' => '2026-02-01', 'method' => 'bank', 'amount' => 100, 'bank_account_id' => $this->bank->id,
            'customer_id' => $this->customer->id, 'sales_invoice_id' => $invoice->id,
        ]);
    }

    public function test_statement_rolls_opening_forward_and_withholding_journal_balances(): void
    {
        $this->customer->update(['opening_balance' => 100]);
        $order = $this->approvedOrder(1000);

        $payments = app(FinancePaymentService::class);
        $payment = $payments->confirm($payments->save(FinancePayment::KIND_CUSTOMER_RECEIPT, [
            'payment_date' => '2026-02-05', 'method' => 'bank', 'amount' => 250, 'bank_account_id' => $this->bank->id,
            'withholding_vat_amount' => 50, 'customer_id' => $this->customer->id, 'order_id' => $order->id,
        ]));

        $statement = app(PartyLedgerService::class)->customerStatement($this->customer->fresh(), '2026-02-01', '2026-12-31');
        $this->assertSame(1100.0, $statement['opening']);
        $this->assertSame(300.0, $statement['total_credit']);
        $this->assertSame(800.0, $statement['closing']);
        $this->assertSame(800.0, (float) $this->customer->fresh()->current_balance);
        $this->assertSame(10250.0, (float) $this->bank->fresh()->current_balance);
        $this->assertSame(700.0, $payments->outstandingFor('order', $order->id));

        $entry = JournalEntry::query()->where('source_type', 'finance_payment')->where('source_id', $payment->id)->firstOrFail();
        $lines = $entry->lines()->get();
        $this->assertSame(300.0, round((float) $lines->sum('debit'), 2));
        $this->assertSame(300.0, round((float) $lines->sum('credit'), 2));
        $this->assertSame(50.0, (float) $lines->firstWhere('line_type', JournalLine::TYPE_WHT_RECEIVABLE)->debit);
    }

    public function test_purchase_pay_now_creates_confirmed_supplier_payment(): void
    {
        $this->actingAs($this->admin)->post(route('company.purchases.store'), [
            'reference_no' => 'PO-1', 'supplier_id' => $this->supplier->id, 'site_id' => $this->siteA->id,
            'purchase_date' => '2026-04-01',
            'items' => [['product_id' => $this->product->id, 'quantity' => 100, 'unit_price' => 10]],
            'payment_status' => 'partial', 'payment_amount' => 400,
            'payment_method' => 'bank_transfer', 'bank_account_id' => $this->bank->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $payment = FinancePayment::query()->where('kind', FinancePayment::KIND_SUPPLIER_PAYMENT)->sole();
        $this->assertSame(FinancePayment::STATUS_CONFIRMED, $payment->status);
        $this->assertSame((int) $this->siteA->id, (int) $payment->site_id);
        $this->assertSame(400.0, (float) InvoiceSettlement::query()->where('finance_payment_id', $payment->id)->sum('amount'));
        $this->assertSame(600.0, (float) $this->supplier->fresh()->current_balance);
        $this->assertSame(9600.0, (float) $this->bank->fresh()->current_balance);
    }

    public function test_purchase_with_payments_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin)->post(route('company.purchases.store'), [
            'reference_no' => 'PO-2', 'supplier_id' => $this->supplier->id, 'site_id' => $this->siteA->id,
            'purchase_date' => '2026-04-01',
            'items' => [['product_id' => $this->product->id, 'quantity' => 10, 'unit_price' => 10]],
            'payment_status' => 'paid', 'payment_method' => 'bank_transfer', 'bank_account_id' => $this->bank->id,
        ])->assertSessionHasNoErrors();

        $purchase = Purchase::query()->sole();
        $this->actingAs($this->admin)->delete(route('company.purchases.destroy', $purchase));

        $this->assertNotSoftDeleted($purchase);
        $this->assertSame(0.0, (float) $this->supplier->fresh()->current_balance);
    }
}
