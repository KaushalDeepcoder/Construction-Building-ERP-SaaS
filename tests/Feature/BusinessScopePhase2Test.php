<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\CashInHandTransaction;
use App\Models\Company;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Permission;
use App\Models\PlanModule;
use App\Models\Role;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Authorization\PermissionCatalogService;
use App\Services\CompanyContext;
use App\Services\Erp\CashInHandService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BusinessScopePhase2Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Company $company;

    private User $admin;

    private User $worker;

    private Site $siteA;

    private Site $siteB;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Cash Tenant', 'slug' => 'cash', 'code' => 'CSH', 'email' => 'cash@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-cash', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        foreach (['sites', 'expenses', 'accounting', 'payments', 'budgets', 'reports'] as $module) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $module, 'is_enabled' => true]);
        }
        Subscription::create([
            'tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active',
            'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);
        $this->company = Company::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Cash Co', 'slug' => 'cash-co', 'code' => 'CCO',
            'status' => 'active', 'is_default' => true, 'default_currency_code' => 'USD',
        ]);

        $adminRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Admin', 'slug' => 'tenant_admin', 'is_system' => true]);
        $this->admin = $this->makeUser('admin@cash.test', $adminRole);

        app(TenantContext::class)->setTenant($this->tenant);
        app(CompanyContext::class)->setCompany($this->company);

        $this->siteA = Site::create(['code' => 'SA', 'name' => 'Alpha Tower', 'status' => 'active']);
        $this->siteB = Site::create(['code' => 'SB', 'name' => 'Bravo Bridge', 'status' => 'active']);
        $this->bank = BankAccount::create([
            'bank_name' => 'Main Bank', 'account_name' => 'Ops', 'account_number' => '0001',
            'opening_balance' => 10000, 'current_balance' => 10000, 'is_active' => true,
        ]);

        app(PermissionCatalogService::class)->sync();
        $workerRole = Role::create(['tenant_id' => $this->tenant->id, 'name' => 'Site Manager', 'slug' => 'site-manager']);
        $workerRole->permissions()->attach(
            Permission::query()->whereIn('slug', ['sites.view', 'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete'])->pluck('id')->all(),
            ['created_at' => now()]
        );
        $this->worker = $this->makeUser('worker@cash.test', $workerRole);
        $this->worker->assignedSites()->attach($this->siteA->id, ['tenant_id' => $this->tenant->id, 'company_id' => $this->company->id]);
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

    private function giveCash(User $user, Site $site, float $amount, ?int $bankId = null, string $date = '2026-03-01'): CashInHand
    {
        $this->actingAs($this->admin)->post(route('company.cash-in-hand.store'), [
            'user_id' => $user->id, 'site_id' => $site->id, 'amount' => $amount,
            'transaction_date' => $date, 'bank_account_id' => $bankId,
        ])->assertSessionHasNoErrors();

        return CashInHand::query()->where('user_id', $user->id)->where('site_id', $site->id)->sole();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function expensePayload(array $overrides = []): array
    {
        return $overrides + [
            'site_id' => $this->siteA->id, 'category' => 'Fuel', 'title' => 'Diesel', 'amount' => 300,
            'currency' => 'USD', 'expense_date' => '2026-03-05', 'payment_method' => 'cash',
        ];
    }

    private function assertJournalBalanced(string $sourceType, int $sourceId, float $total): void
    {
        $entry = JournalEntry::query()->where('source_type', $sourceType)->where('source_id', $sourceId)->firstOrFail();
        $lines = $entry->lines()->get();
        $this->assertSame($total, round((float) $lines->sum('debit'), 2));
        $this->assertSame($total, round((float) $lines->sum('credit'), 2));
    }

    public function test_cash_in_hand_expense_spends_holder_cash_and_reverses_on_edit_and_delete(): void
    {
        $holder = $this->giveCash($this->worker, $this->siteA, 1000, $this->bank->id);
        $this->assertSame(9000.0, (float) $this->bank->fresh()->current_balance);
        $allocation = CashInHandTransaction::query()->where('entry_type', CashInHandTransaction::ENTRY_ALLOCATION)->sole();
        $this->assertJournalBalanced('cash_in_hand_transaction', $allocation->id, 1000.0);

        $this->actingAs($this->worker)->post(route('company.expenses.store'), $this->expensePayload([
            'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $holder->id,
        ]))->assertSessionHasNoErrors();

        $expense = Expense::query()->sole();
        $this->assertSame($holder->id, (int) $expense->cash_in_hand_id);
        $this->assertSame(700.0, (float) $holder->fresh()->current_balance);
        $this->assertSame($expense->id, (int) CashInHandTransaction::query()->where('entry_type', CashInHandTransaction::ENTRY_EXPENSE)->sole()->expense_id);
        $this->assertJournalBalanced('expense', $expense->id, 300.0);
        $creditLine = JournalEntry::query()->where('source_type', 'expense')->sole()->lines()->where('credit', '>', 0)->sole();
        $this->assertSame(JournalLine::TYPE_CASH, $creditLine->line_type);
        $this->assertSame(9000.0, (float) $this->bank->fresh()->current_balance);

        $this->actingAs($this->worker)->put(route('company.expenses.update', $expense), $this->expensePayload([
            'amount' => 250, 'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $holder->id,
        ]))->assertSessionHasNoErrors();
        $this->assertSame(750.0, (float) $holder->fresh()->current_balance);
        $this->assertJournalBalanced('expense', $expense->id, 250.0);

        $this->actingAs($this->worker)->delete(route('company.expenses.destroy', $expense))->assertSessionHasNoErrors();
        $this->assertSame(1000.0, (float) $holder->fresh()->current_balance);
        $this->assertSame(0, JournalEntry::query()->where('source_type', 'expense')->count());

        $totals = app(CashInHandService::class)->holderTotals([$holder->id])[$holder->id];
        $this->assertSame(1000.0, $totals['given']);
        $this->assertSame(0.0, $totals['spent']);
    }

    public function test_expense_cannot_overspend_holder_or_use_a_holder_of_another_site(): void
    {
        $holder = $this->giveCash($this->worker, $this->siteA, 100);
        $adminHolderB = $this->giveCash($this->admin, $this->siteB, 500);

        $this->actingAs($this->worker)->post(route('company.expenses.store'), $this->expensePayload([
            'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $holder->id,
        ]))->assertSessionHasErrors('amount');

        $this->actingAs($this->admin)->post(route('company.expenses.store'), $this->expensePayload([
            'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $adminHolderB->id,
        ]))->assertSessionHasErrors('cash_in_hand_id');

        $this->actingAs($this->worker)->post(route('company.expenses.store'), $this->expensePayload([
            'site_id' => null, 'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $adminHolderB->id, 'amount' => 10,
        ]))->assertSessionHasErrors('cash_in_hand_id');

        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(100.0, (float) $holder->fresh()->current_balance);
        $this->assertSame(500.0, (float) $adminHolderB->fresh()->current_balance);
    }

    public function test_bank_expense_moves_bank_balance_and_posts_journal(): void
    {
        $this->actingAs($this->admin)->post(route('company.expenses.store'), $this->expensePayload([
            'payment_method' => 'bank_transfer',
        ]))->assertSessionHasErrors('bank_account_id');

        $this->actingAs($this->admin)->post(route('company.expenses.store'), $this->expensePayload([
            'payment_method' => 'bank_transfer', 'bank_account_id' => $this->bank->id,
        ]))->assertSessionHasNoErrors();

        $expense = Expense::query()->sole();
        $this->assertSame(9700.0, (float) $this->bank->fresh()->current_balance);
        $this->assertJournalBalanced('expense', $expense->id, 300.0);
        $creditLine = JournalEntry::query()->where('source_type', 'expense')->sole()->lines()->where('credit', '>', 0)->sole();
        $this->assertSame(JournalLine::TYPE_BANK, $creditLine->line_type);

        $this->actingAs($this->admin)->delete(route('company.expenses.destroy', $expense));
        $this->assertSame(10000.0, (float) $this->bank->fresh()->current_balance);
    }

    public function test_cash_return_to_bank_and_statement_roll_forward(): void
    {
        $holder = $this->giveCash($this->worker, $this->siteA, 600, null, '2026-01-10');
        app(CashInHandService::class)->returnCash($holder, 100, '2026-01-20', $this->bank->id, null, $this->admin->id);
        $this->assertSame(10100.0, (float) $this->bank->fresh()->current_balance);
        $return = CashInHandTransaction::query()->where('entry_type', CashInHandTransaction::ENTRY_RETURN)->sole();
        $this->assertJournalBalanced('cash_in_hand_transaction', $return->id, 100.0);
        $this->assertSame(0, JournalEntry::query()->where('source_type', 'cash_in_hand_transaction')->where('source_id', '!=', $return->id)->count());

        $this->actingAs($this->worker)->post(route('company.expenses.store'), $this->expensePayload([
            'amount' => 200, 'expense_date' => '2026-02-15', 'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $holder->id,
        ]))->assertSessionHasNoErrors();

        $statement = app(CashInHandService::class)->statement([$holder->id], '2026-02-01', '2026-12-31');
        $this->assertSame(500.0, $statement['opening']);
        $this->assertSame(200.0, $statement['totals']['spent']);
        $this->assertSame(300.0, $statement['closing']);
        $this->assertSame(300.0, (float) $holder->fresh()->current_balance);

        $this->actingAs($this->admin)->get(route('company.cash-in-hand.index', ['year' => 2026]))
            ->assertOk()->assertSee('worker@cash.test')->assertSee('600.00');
        $this->actingAs($this->admin)->get(route('company.cash-in-hand.show', $holder))
            ->assertOk()->assertSee('Cash returned')->assertSee('Expense #');
        $this->actingAs($this->admin)->get(route('company.cash-in-hand.statement', ['site_id' => $this->siteA->id, 'date_from' => '2026-02-01']))
            ->assertOk()->assertSee('Opening balance')->assertSee('500.00');
        $this->actingAs($this->admin)->get(route('company.cash-in-hand.statement'))
            ->assertOk()->assertSee('Choose a user and/or a site');
    }

    public function test_cash_can_only_be_given_to_company_users_assigned_to_the_site(): void
    {
        $this->actingAs($this->admin)->post(route('company.cash-in-hand.store'), [
            'user_id' => $this->worker->id, 'site_id' => $this->siteB->id, 'amount' => 50, 'transaction_date' => '2026-03-01',
        ])->assertSessionHasErrors('user_id');

        $otherTenant = Tenant::create(['name' => 'Other', 'slug' => 'other', 'code' => 'OTH', 'email' => 'other@test.com', 'status' => 'active']);
        $outsider = User::create([
            'tenant_id' => $otherTenant->id, 'is_super_admin' => false, 'name' => 'Outsider Person',
            'email' => 'outsider@other.test', 'password' => Hash::make('Secret@123'), 'status' => 'active',
        ]);

        $this->actingAs($this->admin)->post(route('company.cash-in-hand.store'), [
            'user_id' => $outsider->id, 'site_id' => $this->siteA->id, 'amount' => 50, 'transaction_date' => '2026-03-01',
        ])->assertSessionHasErrors('user_id');
        $this->actingAs($this->admin)->post(route('company.expenses.store'), $this->expensePayload(['user_id' => $outsider->id]))
            ->assertSessionHasErrors('user_id');
        $this->actingAs($this->admin)->get(route('company.expenses.create'))
            ->assertOk()->assertSee('worker@cash.test')->assertDontSee('Outsider Person');

        $this->assertSame(0, CashInHand::query()->count());
    }

    public function test_inactive_holder_can_return_but_not_receive_or_spend(): void
    {
        $holder = $this->giveCash($this->worker, $this->siteA, 200);
        $holder->update(['is_active' => false]);

        $this->actingAs($this->admin)->post(route('company.cash-in-hand.transaction', $holder), [
            'action' => 'allocate', 'amount' => 50, 'transaction_date' => '2026-03-02',
        ])->assertSessionHasErrors('action');
        $this->actingAs($this->worker)->post(route('company.expenses.store'), $this->expensePayload([
            'amount' => 20, 'payment_method' => 'cash_in_hand', 'cash_in_hand_id' => $holder->id,
        ]))->assertSessionHasErrors('cash_in_hand_id');
        $this->actingAs($this->admin)->post(route('company.cash-in-hand.transaction', $holder), [
            'action' => 'return', 'amount' => 200, 'transaction_date' => '2026-03-02',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0.0, (float) $holder->fresh()->current_balance);
    }
}
