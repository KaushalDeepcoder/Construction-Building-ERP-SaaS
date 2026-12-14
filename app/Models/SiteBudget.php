<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteBudget extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['tenant_id', 'site_id', 'cost_head', 'allocated_amount', 'spent_amount', 'notes'];

    protected function casts(): array
    {
        return ['allocated_amount' => 'decimal:2', 'spent_amount' => 'decimal:2'];
    }

    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
}
