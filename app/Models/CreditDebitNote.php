<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditDebitNote extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'note_kind', 'transaction_type', 'document_number', 'financial_year',
        'note_date', 'customer_id', 'supplier_id', 'sales_invoice_id', 'product_purchase_id',
        'reason_code', 'settlement_method', 'bank_account_id', 'status',
        'stock_movement_confirmed', 'stock_posted', 'is_reversal', 'reversal_of_id',
        'subtotal', 'total_discount', 'total_tax', 'additional_charges', 'adjustment_amount',
        'notes', 'posted_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'note_date' => 'date',
            'stock_movement_confirmed' => 'boolean',
            'stock_posted' => 'boolean',
            'is_reversal' => 'boolean',
            'subtotal' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'total_tax' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'product_purchase_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditDebitNoteItem::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(CreditDebitNoteAudit::class);
    }
}
