<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WastageItem extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'wastage_id',
        'product_id',
        'quantity',
        'wastage_qty',
        'unit_type',
        'adjust_stock',
        'stock_location',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'wastage_qty' => 'decimal:3',
            'adjust_stock' => 'boolean',
        ];
    }

    public function wastage(): BelongsTo
    {
        return $this->belongsTo(Wastage::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
