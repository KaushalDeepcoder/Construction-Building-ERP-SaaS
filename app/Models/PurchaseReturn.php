<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturn extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'company_id', 'reference_no', 'purchase_id', 'supplier_id', 'warehouse_id',
        'product_id', 'quantity', 'unit_price', 'total_amount', 'return_date', 'reason',
    ];

    protected function casts(): array
    {
        return ['return_date' => 'date', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
