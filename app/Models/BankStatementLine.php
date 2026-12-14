<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatementLine extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'bank_statement_id', 'txn_date', 'description',
        'debit', 'credit', 'is_service_charge', 'source_type', 'source_id',
    ];

    protected function casts(): array
    {
        return [
            'txn_date' => 'date',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'is_service_charge' => 'boolean',
        ];
    }

    public function statement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class, 'bank_statement_id');
    }
}
