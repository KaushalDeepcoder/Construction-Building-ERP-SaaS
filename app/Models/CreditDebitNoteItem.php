<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditDebitNoteItem extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'credit_debit_note_id', 'product_id', 'description',
        'quantity', 'unit_price', 'discount', 'tax_percent', 'tax_amount', 'line_total',
        'affects_stock', 'stock_condition', 'stock_location',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'affects_stock' => 'boolean',
        ];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(CreditDebitNote::class, 'credit_debit_note_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
