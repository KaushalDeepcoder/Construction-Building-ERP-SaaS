<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DocumentNumberSequence extends Model
{
    use BelongsToCompany, BelongsToTenant;

    protected $fillable = ['tenant_id', 'company_id', 'document_type', 'prefix', 'financial_year', 'last_number'];

    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }
}
