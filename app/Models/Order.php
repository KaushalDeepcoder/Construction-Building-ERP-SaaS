<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'order_number',
        'site_id',
        'customer_id',
        'site_manager_id',
        'transport_manager_id',
        'generated_purchase_id',
        'expected_delivery_date',
        'status',
        'priority',
        'is_lpo',
        'is_custom_product',
        'is_transport',
        'driver_name',
        'vehicle_number',
        'drop_location',
        'subtotal',
        'other_charges',
        'other_charges_note',
        'vat_percent',
        'total_vat',
        'grand_total',
        'currency',
        'exchange_rate',
        'base_currency_code',
        'base_currency_amount',
        'product_status',
        'note',
        'rejected_note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_delivery_date' => 'date',
            'is_lpo' => 'boolean',
            'is_custom_product' => 'boolean',
            'is_transport' => 'boolean',
            'subtotal' => 'decimal:2',
            'other_charges' => 'decimal:2',
            'vat_percent' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'base_currency_amount' => 'decimal:2',
            'product_status' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function generatedPurchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'generated_purchase_id');
    }

    public function toDefaultAmount(float $amount): float
    {
        $rate = (float) ($this->exchange_rate ?: 1.0);

        return round($amount * $rate, 2);
    }

    public function siteManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_manager_id');
    }

    public function transportManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transport_manager_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'site_order_id');
    }

    public function customProducts(): HasMany
    {
        return $this->hasMany(OrderCustomProduct::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'site_order_id');
    }
}
