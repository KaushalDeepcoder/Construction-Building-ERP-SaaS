<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashInHandTransaction extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'cash_in_hand_id', 'type', 'amount', 'balance_after',
        'transaction_date', 'bank_account_id', 'finance_payment_id', 'description', 'created_by',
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
}
