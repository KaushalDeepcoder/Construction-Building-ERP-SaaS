<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancePaymentNote extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = ['tenant_id', 'company_id', 'finance_payment_id', 'note', 'created_by'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancePayment::class, 'finance_payment_id');
    }
}
