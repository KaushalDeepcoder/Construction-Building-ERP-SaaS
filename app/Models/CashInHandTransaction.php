<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashInHandTransaction extends Model
{
    use BelongsToCompany, BelongsToTenant;

    public const ENTRY_ALLOCATION = 'allocation';

    public const ENTRY_RETURN = 'return';

    public const ENTRY_EXPENSE = 'expense';

    public const ENTRY_EXPENSE_REVERSAL = 'expense_reversal';

    public const ENTRY_CUSTOMER_RECEIPT = 'customer_receipt';

    public const ENTRY_SUPPLIER_PAYMENT = 'supplier_payment';

    public const ENTRY_ADJUSTMENT = 'adjustment';

    public const ENTRY_LABELS = [
        self::ENTRY_ALLOCATION => 'Cash given',
        self::ENTRY_RETURN => 'Cash returned',
        self::ENTRY_EXPENSE => 'Expense',
        self::ENTRY_EXPENSE_REVERSAL => 'Expense reversed',
        self::ENTRY_CUSTOMER_RECEIPT => 'Customer receipt',
        self::ENTRY_SUPPLIER_PAYMENT => 'Supplier payment',
        self::ENTRY_ADJUSTMENT => 'Adjustment',
    ];

    protected $fillable = [
        'tenant_id', 'company_id', 'cash_in_hand_id', 'type', 'entry_type', 'amount', 'balance_after',
        'transaction_date', 'bank_account_id', 'finance_payment_id', 'expense_id', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function cashInHand(): BelongsTo
    {
        return $this->belongsTo(CashInHand::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function financePayment(): BelongsTo
    {
        return $this->belongsTo(FinancePayment::class);
    }

    public function entryLabel(): string
    {
        return self::ENTRY_LABELS[$this->entry_type] ?? ucfirst((string) $this->entry_type);
    }
}
