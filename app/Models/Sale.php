<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'company_id', 'reference_no', 'customer_id', 'warehouse_id', 'site_id',
        'sale_date', 'subtotal', 'tax_amount', 'total_amount', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['sale_date' => 'date', 'subtotal' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function items(): HasMany { return $this->hasMany(SaleItem::class); }
}
