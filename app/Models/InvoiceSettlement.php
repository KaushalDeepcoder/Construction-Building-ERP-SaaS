<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InvoiceSettlement extends Model
{
    use BelongsToCompany, BelongsToTenant;

    public const KIND_RECEIPT = 'receipt';

    public const KIND_REFUND = 'refund';

    protected $fillable = [
        'tenant_id', 'company_id', 'kind', 'source_type', 'source_id',
        'finance_payment_id', 'credit_debit_note_id', 'amount', 'settled_on',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'settled_on' => 'date',
        ];
    }
}
