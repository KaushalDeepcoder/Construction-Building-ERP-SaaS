<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'user_id',
        'site_id',
        'account_id',
        'bank_account_id',
        'cash_in_hand_id',
        'expense_category_id',
        'category',
        'title',
        'amount',
        'currency',
        'exchange_rate',
        'base_currency_code',
        'base_currency_amount',
        'default_amount',
        'payment_method',
        'reference',
        'expense_date',
        'notes',
        'items',
        'note_lines',
        'attachments',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'base_currency_amount' => 'decimal:2',
            'default_amount' => 'decimal:2',
            'items' => 'array',
            'note_lines' => 'array',
            'attachments' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function cashInHand(): BelongsTo
    {
        return $this->belongsTo(CashInHand::class);
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function baseAmount(): float
    {
        if ((float) $this->base_currency_amount > 0) {
            return round((float) $this->base_currency_amount, 2);
        }
        if ((float) $this->default_amount > 0) {
            return round((float) $this->default_amount, 2);
        }

        return $this->toDefaultAmount((float) $this->amount);
    }

    public function usesCashInHand(): bool
    {
        return $this->payment_method === 'cash_in_hand';
    }

    public function usesBank(): bool
    {
        return ! in_array($this->payment_method, ['cash', 'cash_in_hand'], true);
    }

    public function toDefaultAmount(float $amount): float
    {
        $rate = (float) ($this->exchange_rate ?: 1.0);

        return round($amount * $rate, 2);
    }
}
