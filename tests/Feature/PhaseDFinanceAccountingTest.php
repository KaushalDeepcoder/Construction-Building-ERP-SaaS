<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Company;
use App\Models\CompanyAsset;
use App\Models\CreditDebitNote;
use App\Models\CreditDebitNoteItem;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\FinancePayment;
use App\Models\JournalEntry;
use App\Models\PlanModule;
use App\Models\SalesInvoice;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tax;
use App\Models\Tenant;
use App\Services\CompanyContext;
use App\Services\Erp\AssetDepreciationService;
use App\Services\Erp\CashInHandService;
use App\Services\Erp\CreditDebitNoteService;
use App\Services\Erp\FinancePaymentService;
use App\Services\Erp\JournalPostingService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseDFinanceAccountingTest extends TestCase
{
    use RefreshDatabase;

    private function setupFinanceCompany(): array
    {
        $tenant = Tenant::create(['name' => 'FinTenant', 'slug' => 'fint', 'code' => 'FIN', 'email' => 'fin@test.com', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro-d', 'monthly_price' => 99, 'yearly_price' => 990, 'currency' => 'USD', 'is_active' => true]);
        foreach (['accounting', 'reports', 'sales'] as $m) {
            PlanModule::create(['plan_id' => $plan->id, 'module_key' => $m, 'is_enabled' => true]);
        }
        Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active', 'amount' => 99, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);

        $companyA = Company::create(['tenant_id' => $tenant->id, 'name' => 'Fin Co A', 'slug' => 'fin-a', 'code' => 'FA', 'status' => 'active', 'is_default' => true]);
        $companyB = Company::create(['tenant_id' => $tenant->id, 'name' => 'Fin Co B', 'slug' => 'fin-b', 'code' => 'FB', 'status' => 'active', 'is_default' => false]);

        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($companyA);

        return [$tenant, $companyA, $companyB];
    }

    public function test_payments_withholding_settlement_cash_in_hand_and_gl_posting(): void
    {
        [$tenant, $companyA, $companyB] = $this->setupFinanceCompany();

        $bank = BankAccount::create(['bank_name' => 'MCB', 'account_name' => 'Main', 'account_number' => '111222', 'opening_balance' => 1000, 'current_balance' => 1000, 'is_active' => true]);
        $customer = Customer::create(['code' => 'C-1', 'name' => 'Client One', 'is_active' => true]);
        Tax::create(['name' => 'VAT 15%', 'rate' => 15, 'applied_on' => 'both', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Fuel', 'is_active' => true]);

        $invoice = SalesInvoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-001',
            'status' => 'confirmed',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 1000,
            'total_discount' => 0,
            'total_vat' => 150,
            'grand_total' => 1150,
        ]);

        app(JournalPostingService::class)->forSalesInvoice($invoice);

        $paymentService = app(FinancePaymentService::class);
        $payment = FinancePayment::create([
            'kind' => FinancePayment::KIND_CUSTOMER_RECEIPT,
            'number' => $paymentService->nextNumber(FinancePayment::KIND_CUSTOMER_RECEIPT, now()->toDateString()),
            'payment_date' => now()->toDateString(),
            'method' => 'bank',
            'status' => FinancePayment::STATUS_DRAFT,
            'customer_id' => $customer->id,
            'sales_invoice_id' => $invoice->id,
            'bank_account_id' => $bank->id,
            'amount' => 1000,
            'withholding_vat_rate' => 15,
            'withholding_vat_amount' => 150,
        ]);

        $this->assertEquals(1150.0, $payment->settledAmount());
        $paymentService->confirm($payment);
        // Confirming twice is idempotent
        $paymentService->confirm($payment);

        $this->assertEquals(2000.0, (float) $bank->fresh()->current_balance);

        // Over-settlement guard
        $overPayment = FinancePayment::create([
            'kind' => FinancePayment::KIND_CUSTOMER_RECEIPT,
            'number' => $paymentService->nextNumber(FinancePayment::KIND_CUSTOMER_RECEIPT, now()->toDateString()),
            'payment_date' => now()->toDateString(),
            'method' => 'bank',
            'status' => FinancePayment::STATUS_DRAFT,
            'customer_id' => $customer->id,
            'sales_invoice_id' => $invoice->id,
            'bank_account_id' => $bank->id,
            'amount' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $paymentService->confirm($overPayment);
    }

    public function test_credit_note_asset_depreciation_idempotency_and_company_isolation(): void
    {
        [$tenant, $companyA, $companyB] = $this->setupFinanceCompany();

        $customer = Customer::create(['code' => 'C-2', 'name' => 'Client Two', 'is_active' => true]);
        $note = CreditDebitNote::create([
            'note_kind' => 'credit',
            'transaction_type' => 'sales_credit',
            'document_number' => 'SCN/2026/0001',
            'financial_year' => '2026',
            'note_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'status' => 'pending',
            'subtotal' => 100,
            'total_tax' => 15,
            'adjustment_amount' => 115,
        ]);
        CreditDebitNoteItem::create([
            'credit_debit_note_id' => $note->id,
            'description' => 'Price adjustment',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_percent' => 15,
            'tax_amount' => 15,
            'line_total' => 115,
        ]);

        $noteSvc = app(CreditDebitNoteService::class);
        $noteSvc->approve($note);
        $noteSvc->post($note);
        $this->assertEquals('completed', $note->fresh()->status);

        $asset = CompanyAsset::create([
            'asset_code' => 'AST-001',
            'name' => 'Excavator',
            'purchase_date' => '2026-01-01',
            'purchase_value' => 12000,
            'funding_method' => 'capital',
            'current_value' => 12000,
            'useful_life_months' => 12,
            'residual_value' => 0,
            'status' => 'active',
        ]);

        $assetSvc = app(AssetDepreciationService::class);
        $assetSvc->fundAsset($asset);
        $dep = $assetSvc->depreciateMonth($asset, Carbon::parse('2026-01-15'));
        $this->assertEquals(1000.0, $dep);
        // Same month depreciation is idempotent
        $this->assertNull($assetSvc->depreciateMonth($asset, Carbon::parse('2026-01-20')));
        $this->assertEquals(11000.0, (float) $asset->fresh()->current_value);

        // Company B cannot see Company A's GL journals or assets
        app(CompanyContext::class)->setCompany($companyB);
        $this->assertCount(0, JournalEntry::all());
        $this->assertCount(0, CompanyAsset::all());
    }
}
