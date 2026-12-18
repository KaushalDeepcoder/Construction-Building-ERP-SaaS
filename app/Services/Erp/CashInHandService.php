<?php

namespace App\Services\Erp;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\CashInHandTransaction;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashInHandService
{
    public function holderFor(int $userId, ?int $siteId = null, ?int $createdBy = null): CashInHand
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();

        return CashInHand::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'user_id' => $userId,
                'site_id' => $siteId,
            ],
            [
                'current_balance' => 0.00,
                'is_active' => true,
                'created_by' => $createdBy,
            ]
        );
    }

    public function record(
        CashInHand $holder,
        string $type,
        float $amount,
        string $date,
        ?int $bankAccountId = null,
        ?int $financePaymentId = null,
        ?string $description = null,
        ?int $createdBy = null
    ): CashInHandTransaction {
        if (! in_array($type, ['in', 'out'], true) || $amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Cash transaction requires valid type and positive amount.']);
        }

        return DB::transaction(function () use ($holder, $type, $amount, $date, $bankAccountId, $financePaymentId, $description, $createdBy): CashInHandTransaction {
            $locked = CashInHand::query()->lockForUpdate()->findOrFail($holder->id);
            if (! $locked->is_active) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'This cash in-hand account is inactive.']);
            }
            $current = (float) $locked->current_balance;

            if ($type === 'out' && ($amount - $current) > 0.009) {
                throw ValidationException::withMessages(['amount' => "Insufficient cash in-hand balance ({$current})."]);
            }

            $balanceAfter = $type === 'in' ? round($current + $amount, 2) : round($current - $amount, 2);
            $locked->update(['current_balance' => $balanceAfter]);

            if ($financePaymentId === null && $bankAccountId !== null) {
                $bank = BankAccount::query()->lockForUpdate()->findOrFail($bankAccountId);
                $bankDelta = $type === 'out' ? round($amount, 2) : -round($amount, 2);
                $bank->update(['current_balance' => round((float) $bank->current_balance + $bankDelta, 2)]);
            }

            return CashInHandTransaction::create([
                'tenant_id' => $locked->tenant_id,
                'company_id' => $locked->company_id,
                'cash_in_hand_id' => $locked->id,
                'type' => $type,
                'amount' => round($amount, 2),
                'balance_after' => $balanceAfter,
                'transaction_date' => $date,
                'bank_account_id' => $bankAccountId,
                'finance_payment_id' => $financePaymentId,
                'description' => $description,
                'created_by' => $createdBy,
            ]);
        });
    }
}
