<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteStockTransfer extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'reference_no', 'from_site_id', 'to_site_id', 'transfer_date',
        'expected_delivery_date', 'status', 'notes', 'created_by', 'approved_by', 'dispatched_by',
        'received_by', 'rejected_by', 'cancelled_by', 'approved_at', 'dispatched_at', 'received_at', 'rejected_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return ['transfer_date' => 'date', 'expected_delivery_date' => 'date', 'approved_at' => 'datetime', 'dispatched_at' => 'datetime', 'received_at' => 'datetime', 'rejected_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function fromSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'from_site_id');
    }

    public function toSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'to_site_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SiteStockTransferItem::class);
    }
}
