<?php

namespace App\Services\Erp;

use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single place where an expense moves money: bank balance, cash in-hand and the journal.
 * Amounts posted are always the base-currency value of the expense.
 */
class ExpenseService
{
    public const METHODS = ['cash', 'cash_in_hand', 'bank_transfer', 'cheque', 'upi'];

    public function __construct(
        private readonly CashInHandService $cashInHand,
        private readonly JournalPostingService $journals,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public function create(array $values, ?int $userId): Expense
    {
        return DB::transaction(function () use ($values, $userId): Expense {
            $expense = Expense::create($this->resolveMoneySource($values));
            $this->applyEffects($expense, $userId, true);

            return $expense->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(Expense $expense, array $values, ?int $userId): Expense
    {
        return DB::transaction(function () use ($expense, $values, $userId): Expense {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            $values = $this->resolveMoneySource($values);

            $cashChanged = ($expense->usesCashInHand() ? (int) $expense->cash_in_hand_id : null) !== ($values['payment_method'] === 'cash_in_hand' ? (int) $values['cash_in_hand_id'] : null)
                || abs($expense->baseAmount() - round((float) $values['base_currency_amount'], 2)) > 0.009;

            $this->reverseEffects($expense, $userId, $cashChanged);
            $expense->update($values);
            $this->applyEffects($expense->fresh(), $userId, $cashChanged);

            return $expense->fresh();
        });
    }

    public function delete(Expense $expense, ?int $userId): void
    {
        DB::transaction(function () use ($expense, $userId): void {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            $this->reverseEffects($expense, $userId, true);
            $expense->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function resolveMoneySource(array $values): array
    {
        $method = (string) ($values['payment_method'] ?? 'cash');
        if (! in_array($method, self::METHODS, true)) {
            throw ValidationException::withMessages(['payment_method' => 'Select a valid payment method.']);
        }
        $values['payment_method'] = $method;

        if ($method === 'cash_in_hand') {
            $holder = empty($values['cash_in_hand_id']) ? null : CashInHand::query()->find($values['cash_in_hand_id']);
            if (! $holder || ! $holder->is_active) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'Select an active cash in-hand holder.']);
            }
            if (empty($values['site_id'])) {
                $values['site_id'] = $holder->site_id;
            } elseif ($holder->site_id && (int) $holder->site_id !== (int) $values['site_id']) {
                throw ValidationException::withMessages(['cash_in_hand_id' => 'This cash holder belongs to a different site than the expense.']);
            }
            $values['bank_account_id'] = null;
        } elseif ($method === 'cash') {
            $values['bank_account_id'] = null;
            $values['cash_in_hand_id'] = null;
        } else {
            if (empty($values['bank_account_id']) || ! BankAccount::query()->whereKey($values['bank_account_id'])->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['bank_account_id' => 'Select the bank account this expense was paid from.']);
            }
            $values['cash_in_hand_id'] = null;
        }

        return $values;
    }

    private function applyEffects(Expense $expense, ?int $userId, bool $moveCash): void
    {
        $amount = $expense->baseAmount();

        if ($expense->usesBank() && $expense->bank_account_id) {
            BankAccount::query()->whereKey($expense->bank_account_id)->decrement('current_balance', $amount);
        }
        if ($moveCash && $expense->usesCashInHand() && $expense->cash_in_hand_id) {
            $this->cashInHand->spendForExpense($expense, $userId);
        }
        $this->journals->forExpense($expense, $userId);
    }

    private function reverseEffects(Expense $expense, ?int $userId, bool $moveCash): void
    {
        $amount = $expense->baseAmount();

        if ($expense->usesBank() && $expense->bank_account_id) {
            BankAccount::query()->whereKey($expense->bank_account_id)->increment('current_balance', $amount);
        }
        if ($moveCash) {
            $this->cashInHand->reverseExpense($expense, $userId);
        }
        $this->journals->removeFor('expense', $expense->id);
    }
}
