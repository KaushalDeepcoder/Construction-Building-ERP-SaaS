<?php

namespace App\Services\Erp;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\CashInHandTransaction as Tx;
use App\Models\Expense;
use App\Models\JournalLine;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cash held by site users. All amounts are in the company's base currency.
 *
 * Money only enters/leaves the books when a bank account is involved: handing office cash to a
 * holder (or taking it back) is a move inside the Cash GL account, so no journal is posted for it.
 */
class CashInHandService
{
    public function __construct(private readonly JournalPostingService $journals) {}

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
        ?int $createdBy = null,
        ?string $entryType = null,
        ?int $expenseId = null
    ): Tx {
        if (! in_array($type, ['in', 'out'], true) || $amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Cash transaction requires valid type and positive amount.']);
        }

        $entryType ??= match (true) {
            $financePaymentId !== null => $type === 'in' ? Tx::ENTRY_CUSTOMER_RECEIPT : Tx::ENTRY_SUPPLIER_PAYMENT,
            default => Tx::ENTRY_ADJUSTMENT,
        };

        return DB::transaction(function () use ($holder, $type, $amount, $date, $bankAccountId, $financePaymentId, $description, $createdBy, $entryType, $expenseId): Tx {
            $locked = CashInHand::query()->lockForUpdate()->findOrFail($holder->id);
            if (! $locked->is_active && $type === 'out' && $entryType !== Tx::ENTRY_RETURN) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'This cash in-hand account is inactive.']);
            }
            $current = (float) $locked->current_balance;

            if ($type === 'out' && ($amount - $current) > 0.009) {
                throw ValidationException::withMessages(['amount' => 'Insufficient cash in-hand balance ('.number_format($current, 2).').']);
            }

            $balanceAfter = $type === 'in' ? round($current + $amount, 2) : round($current - $amount, 2);
            $locked->update(['current_balance' => $balanceAfter]);

            if ($financePaymentId === null && $bankAccountId !== null) {
                $bank = BankAccount::query()->lockForUpdate()->findOrFail($bankAccountId);
                $bankDelta = $type === 'out' ? round($amount, 2) : -round($amount, 2);
                $bank->update(['current_balance' => round((float) $bank->current_balance + $bankDelta, 2)]);
            }

            return Tx::create([
                'tenant_id' => $locked->tenant_id,
                'company_id' => $locked->company_id,
                'cash_in_hand_id' => $locked->id,
                'type' => $type,
                'entry_type' => $entryType,
                'amount' => round($amount, 2),
                'balance_after' => $balanceAfter,
                'transaction_date' => $date,
                'bank_account_id' => $bankAccountId,
                'finance_payment_id' => $financePaymentId,
                'expense_id' => $expenseId,
                'description' => $description,
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * Give cash to a holder, optionally withdrawn from a bank account.
     */
    public function allocate(CashInHand $holder, float $amount, string $date, ?int $bankAccountId, ?string $description, ?int $userId): Tx
    {
        return DB::transaction(function () use ($holder, $amount, $date, $bankAccountId, $description, $userId): Tx {
            $tx = $this->record($holder, 'in', $amount, $date, $bankAccountId, null, $description ?: 'Cash given', $userId, Tx::ENTRY_ALLOCATION);
            $this->postBankJournal($tx, $userId);

            return $tx;
        });
    }

    /**
     * Holder hands unused cash back to the office, optionally deposited into a bank account.
     */
    public function returnCash(CashInHand $holder, float $amount, string $date, ?int $bankAccountId, ?string $description, ?int $userId): Tx
    {
        return DB::transaction(function () use ($holder, $amount, $date, $bankAccountId, $description, $userId): Tx {
            $tx = $this->record($holder, 'out', $amount, $date, $bankAccountId, null, $description ?: 'Cash returned', $userId, Tx::ENTRY_RETURN);
            $this->postBankJournal($tx, $userId);

            return $tx;
        });
    }

    public function spendForExpense(Expense $expense, ?int $userId): Tx
    {
        $holder = CashInHand::query()->findOrFail($expense->cash_in_hand_id);

        return $this->record(
            $holder, 'out', $expense->baseAmount(), $expense->expense_date->toDateString(),
            null, null, "Expense: {$expense->title}", $userId, Tx::ENTRY_EXPENSE, $expense->id
        );
    }

    /**
     * Give back whatever cash is still booked against an expense (used before editing or deleting it).
     */
    public function reverseExpense(Expense $expense, ?int $userId): ?Tx
    {
        $rows = Tx::query()->where('expense_id', $expense->id)->get(['cash_in_hand_id', 'type', 'amount']);
        if ($rows->isEmpty()) {
            return null;
        }

        $holderId = (int) $rows->first()->cash_in_hand_id;
        $net = round($rows->sum(fn (Tx $row) => $row->type === 'out' ? (float) $row->amount : -(float) $row->amount), 2);
        if ($net <= 0.009) {
            return null;
        }

        return $this->record(
            CashInHand::query()->findOrFail($holderId), 'in', $net, now()->toDateString(),
            null, null, "Reversal of expense: {$expense->title}", $userId, Tx::ENTRY_EXPENSE_REVERSAL, $expense->id
        );
    }

    /**
     * Given / received / spent / returned per holder for a period.
     *
     * @param  list<int>  $holderIds
     * @return array<int, array{given: float, received: float, spent: float, returned: float, adjusted: float}>
     */
    public function holderTotals(array $holderIds, ?string $from = null, ?string $to = null): array
    {
        $totals = [];
        foreach ($holderIds as $id) {
            $totals[(int) $id] = $this->emptyTotals();
        }
        if ($holderIds === []) {
            return $totals;
        }

        Tx::query()
            ->whereIn('cash_in_hand_id', $holderIds)
            ->when($from, fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('transaction_date', '<=', $to))
            ->groupBy('cash_in_hand_id', 'entry_type', 'type')
            ->select(['cash_in_hand_id', 'entry_type', 'type', DB::raw('SUM(amount) as total')])
            ->get()
            ->each(function ($row) use (&$totals): void {
                $this->addToTotals($totals[(int) $row->cash_in_hand_id], (string) $row->entry_type, (string) $row->type, (float) $row->total);
            });

        return $totals;
    }

    /**
     * Running statement across one or more holders (user-wise or site-wise).
     *
     * @param  list<int>  $holderIds
     * @return array{opening: float, entries: Collection<int, array<string, mixed>>, totals: array<string, float>, closing: float}
     */
    public function statement(array $holderIds, ?string $from = null, ?string $to = null): array
    {
        $opening = $from && $holderIds !== []
            ? round((float) Tx::query()
                ->whereIn('cash_in_hand_id', $holderIds)
                ->whereDate('transaction_date', '<', $from)
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE -amount END), 0) as net")
                ->toBase()
                ->first()?->net, 2)
            : 0.0;

        $rows = $holderIds === [] ? collect() : Tx::query()
            ->with(['cashInHand.user', 'cashInHand.site', 'bankAccount', 'expense', 'financePayment'])
            ->whereIn('cash_in_hand_id', $holderIds)
            ->when($from, fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('transaction_date', '<=', $to))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totals = $this->emptyTotals();
        $balance = $opening;
        $entries = $rows->map(function (Tx $tx) use (&$balance, &$totals): array {
            $in = $tx->type === 'in' ? (float) $tx->amount : 0.0;
            $out = $tx->type === 'out' ? (float) $tx->amount : 0.0;
            $balance = round($balance + $in - $out, 2);
            $this->addToTotals($totals, (string) $tx->entry_type, (string) $tx->type, (float) $tx->amount);

            return [
                'transaction' => $tx,
                'date' => $tx->transaction_date,
                'holder' => $tx->cashInHand?->user?->name,
                'site' => $tx->cashInHand?->site?->name,
                'label' => $tx->entryLabel(),
                'description' => $tx->description,
                'in' => $in,
                'out' => $out,
                'balance' => $balance,
            ];
        });

        return [
            'opening' => $opening,
            'entries' => $entries,
            'totals' => $totals,
            'closing' => $balance,
        ];
    }

    private function postBankJournal(Tx $tx, ?int $userId): void
    {
        if (! $tx->bank_account_id) {
            return;
        }

        $amount = (float) $tx->amount;
        $cashLine = ['line_type' => JournalLine::TYPE_CASH, 'reference_id' => $tx->cash_in_hand_id];
        $bankLine = ['line_type' => JournalLine::TYPE_BANK, 'reference_id' => $tx->bank_account_id];
        $lines = $tx->type === 'in'
            ? [$cashLine + ['debit' => $amount], $bankLine + ['credit' => $amount]]
            : [$bankLine + ['debit' => $amount], $cashLine + ['credit' => $amount]];

        $this->journals->postIfNew('cash_in_hand_transaction', $tx->id, $tx->transaction_date->toDateString(), $tx->entryLabel().' — '.$tx->description, $lines, $userId);
    }

    /**
     * @return array{given: float, received: float, spent: float, returned: float, adjusted: float}
     */
    private function emptyTotals(): array
    {
        return ['given' => 0.0, 'received' => 0.0, 'spent' => 0.0, 'returned' => 0.0, 'adjusted' => 0.0];
    }

    /**
     * @param  array{given: float, received: float, spent: float, returned: float, adjusted: float}  $totals
     */
    private function addToTotals(array &$totals, string $entryType, string $type, float $amount): void
    {
        $signed = $type === 'in' ? $amount : -$amount;
        $key = match ($entryType) {
            Tx::ENTRY_ALLOCATION => 'given',
            Tx::ENTRY_CUSTOMER_RECEIPT => 'received',
            Tx::ENTRY_EXPENSE, Tx::ENTRY_EXPENSE_REVERSAL, Tx::ENTRY_SUPPLIER_PAYMENT => 'spent',
            Tx::ENTRY_RETURN => 'returned',
            default => 'adjusted',
        };

        // given/received are inflows; spent/returned are shown as positive outflows.
        $totals[$key] = round($totals[$key] + (in_array($key, ['spent', 'returned'], true) ? -$signed : $signed), 2);
    }
}
