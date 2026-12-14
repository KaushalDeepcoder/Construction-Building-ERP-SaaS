<?php

namespace App\Services\Erp;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\DocumentNumberSequence;
use App\Models\FinancePayment;
use App\Models\InvoiceSettlement;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancePaymentService
{
    public function __construct(
        private readonly CashInHandService $cashInHand,
        private readonly JournalPostingService $journals
    ) {}

    public function nextNumber(string $kind, string $date): string
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();
        $year = date('Y', strtotime($date));

        $prefix = match ($kind) {
            FinancePayment::KIND_CUSTOMER_RECEIPT => 'RCPT',
            FinancePayment::KIND_SUPPLIER_PAYMENT => 'SPAY',
            FinancePayment::KIND_EXPENSE_PAYMENT => 'EPAY',
            default => 'PAY',
        };

        $seq = DocumentNumberSequence::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->where('document_type', $kind)
            ->where('financial_year', $year)
            ->lockForUpdate()
            ->first();

        if (! $seq) {
            $seq = DocumentNumberSequence::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'document_type' => $kind,
                'prefix' => $prefix,
                'financial_year' => $year,
                'last_number' => 0,
            ]);
        }

        $seq->increment('last_number');

        return sprintf('%s/%s/%04d', $prefix, $year, $seq->last_number);
    }

    public function confirm(FinancePayment $payment, ?int $userId = null): FinancePayment
    {
        return DB::transaction(function () use ($payment, $userId): FinancePayment {
            $locked = FinancePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->isConfirmed()) {
                return $locked;
            }

            $this->assertWithinOutstanding($locked);

            if ($locked->usesCashInHand() && $locked->cash_in_hand_id) {
                $holder = CashInHand::findOrFail($locked->cash_in_hand_id);
                $type = $locked->kind === FinancePayment::KIND_CUSTOMER_RECEIPT ? 'in' : 'out';
                $this->cashInHand->record(
                    $holder,
                    $type,
                    (float) $locked->amount,
                    $locked->payment_date->toDateString(),
                    $locked->bank_account_id,
                    $locked->id,
                    "Payment {$locked->number}",
                    $userId
                );
            } elseif ($locked->bank_account_id) {
                $bank = BankAccount::query()->lockForUpdate()->findOrFail($locked->bank_account_id);
                $delta = $locked->kind === FinancePayment::KIND_CUSTOMER_RECEIPT ? (float) $locked->amount : -(float) $locked->amount;
                $bank->update(['current_balance' => round((float) $bank->current_balance + $delta, 2)]);
            }

            if ($source = $this->resolveSettlementSource($locked)) {
                InvoiceSettlement::create([
                    'tenant_id' => $locked->tenant_id,
                    'company_id' => $locked->company_id,
                    'kind' => InvoiceSettlement::KIND_RECEIPT,
                    'source_type' => $source['type'],
                    'source_id' => $source['id'],
                    'finance_payment_id' => $locked->id,
                    'amount' => $locked->settledAmount(),
                    'settled_on' => $locked->payment_date->toDateString(),
                ]);
            }

            $locked->update([
                'status' => FinancePayment::STATUS_CONFIRMED,
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            $this->journals->forFinancePayment($locked);

            return $locked->fresh();
        });
    }

    private function assertWithinOutstanding(FinancePayment $payment): void
    {
        $source = $this->resolveSettlementSource($payment);
        if (! $source) {
            return;
        }

        $docTotal = match ($source['type']) {
            'sales_invoice' => (float) SalesInvoice::findOrFail($source['id'])->grand_total,
            'order' => (float) Order::findOrFail($source['id'])->grand_total,
            'product_purchase' => (float) Purchase::findOrFail($source['id'])->total_amount,
            default => 0.0,
        };

        if ($docTotal <= 0) {
            return;
        }

        $settled = (float) InvoiceSettlement::query()
            ->where('source_type', $source['type'])
            ->where('source_id', $source['id'])
            ->lockForUpdate()
            ->sum('amount');

        $outstanding = max(0.0, round($docTotal - $settled, 2));
        if (($payment->settledAmount() - $outstanding) > 0.009) {
            throw ValidationException::withMessages([
                'amount' => "Payment settlement ({$payment->settledAmount()}) exceeds outstanding balance ({$outstanding}).",
            ]);
        }
    }

    /**
     * @return array{type: string, id: int}|null
     */
    private function resolveSettlementSource(FinancePayment $payment): ?array
    {
        if ($payment->sales_invoice_id) {
            return ['type' => 'sales_invoice', 'id' => (int) $payment->sales_invoice_id];
        }
        if ($payment->order_id) {
            return ['type' => 'order', 'id' => (int) $payment->order_id];
        }
        if ($payment->product_purchase_id) {
            return ['type' => 'product_purchase', 'id' => (int) $payment->product_purchase_id];
        }

        return null;
    }
}
