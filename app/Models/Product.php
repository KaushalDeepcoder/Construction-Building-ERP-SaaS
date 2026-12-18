<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'category_id',
        'unit_id',
        'sku',
        'name',
        'item_type',
        'is_product',
        'purchase_unit',
        'conversion_rate',
        'store',
        'store_manager_id',
        'purchase_price',
        'selling_price',
        'reorder_level',
        'low_stock_threshold',
        'store_stock_settings',
        'available_qty',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_product' => 'integer',
            'conversion_rate' => 'decimal:4',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'low_stock_threshold' => 'integer',
            'store_stock_settings' => 'array',
            'available_qty' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function storeManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'store_manager_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function siteStockBalances(): HasMany
    {
        return $this->hasMany(SiteStockBalance::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_materials', 'product_id', 'material_id')
            ->withPivot(['quantity', 'unit_type', 'tenant_id', 'company_id'])
            ->withTimestamps();
    }

    public function effectiveConversionRate(): float
    {
        $rate = (float) ($this->conversion_rate ?? 1);
        $stockUnit = $this->unit?->short_name ?? '';
        $purchaseUnit = (string) ($this->purchase_unit ?? '');

        if ($rate <= 0 || ($purchaseUnit !== '' && $stockUnit !== '' && strcasecmp($purchaseUnit, $stockUnit) === 0)) {
            return 1.0;
        }

        return $rate;
    }

    public function purchaseQtyToStock(float $purchaseQty): float
    {
        return round($purchaseQty * $this->effectiveConversionRate(), 4);
    }

    public function stockQtyToPurchase(float $stockQty): float
    {
        $rate = $this->effectiveConversionRate();

        return $rate > 0 ? round($stockQty / $rate, 4) : 0.0;
    }
}
