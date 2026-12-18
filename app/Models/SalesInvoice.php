<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'site_order_id',
        'sale_id',
        'customer_id',
        'number',
        'status',
        'invoice_date',
        'invoice_amount',
        'subtotal',
        'total_discount',
        'total_vat',
        'grand_total',
        'notes',
        'confirmed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'confirmed_at' => 'datetime',
            'invoice_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'total_vat' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'site_order_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function billedAmount(): float
    {
        if ($this->invoice_amount !== null) {
            return round((float) $this->invoice_amount, 2);
        }

        return round((float) $this->grand_total, 2);
    }

    public function isPartial(): bool
    {
        return $this->invoice_amount !== null;
    }

    public function isAutoOrderInvoice(): bool
    {
        return $this->site_order_id !== null && $this->number === 'INV-ORD'.$this->site_order_id;
    }

    public function revenueNet(): float
    {
        $grand = (float) $this->grand_total;
        $vat = (float) $this->total_vat;
        $net = $this->subtotal !== null && (float) $this->subtotal > 0
            ? (float) $this->subtotal
            : max(0.0, $grand - $vat);
        $billed = $this->billedAmount();

        if ($this->invoice_amount === null || $grand <= 0.009 || abs($billed - $grand) < 0.009) {
            return round($net, 2);
        }

        return round($billed * ($net / $grand), 2);
    }
}
