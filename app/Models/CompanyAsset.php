<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyAsset extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'company_id', 'asset_code', 'name', 'category', 'purchase_date', 'purchase_value',
        'funding_method', 'bank_account_id', 'supplier_id', 'funded_at', 'funding_journal_entry_id',
        'current_value', 'depreciation_method', 'useful_life_months', 'residual_value',
        'depreciation_start_date', 'last_depreciated_on', 'accumulated_depreciation',
        'assigned_to', 'site_id', 'status', 'disposed_at', 'book_value_at_disposal', 'disposal_proceeds', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'funded_at' => 'datetime',
            'depreciation_start_date' => 'date',
            'last_depreciated_on' => 'date',
            'disposed_at' => 'datetime',
            'purchase_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'residual_value' => 'decimal:2',
            'accumulated_depreciation' => 'decimal:2',
            'book_value_at_disposal' => 'decimal:2',
            'disposal_proceeds' => 'decimal:2',
            'useful_life_months' => 'integer',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
