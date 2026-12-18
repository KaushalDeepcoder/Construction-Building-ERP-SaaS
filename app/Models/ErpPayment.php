<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpPayment extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'company_id', 'reference_no', 'party_type', 'customer_id', 'supplier_id',
        'bank_account_id', 'direction', 'amount', 'payment_date', 'payment_method', 'notes',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function bankAccount(): BelongsTo { return $this->belongsTo(BankAccount::class); }
}
