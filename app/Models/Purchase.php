<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'reference_no',
        'supplier_id',
        'warehouse_id',
        'site_id',
        'generated_order_id',
        'purchase_date',
        'subtotal',
        'other_charges',
        'other_charges_note',
        'vat_percent',
        'tax_amount',
        'total_amount',
        'currency',
        'exchange_rate',
        'base_currency_code',
        'base_currency_amount',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'vat_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'base_currency_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function generatedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'generated_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function toDefaultAmount(float $amount): float
    {
        $rate = (float) ($this->exchange_rate ?: 1.0);

        return round($amount * $rate, 2);
    }
}
