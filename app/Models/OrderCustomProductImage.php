<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCustomProductImage extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'order_custom_product_id',
        'image_path',
    ];

    public function customProduct(): BelongsTo
    {
        return $this->belongsTo(OrderCustomProduct::class, 'order_custom_product_id');
    }
}
