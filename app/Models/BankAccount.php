<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'company_id', 'bank_name', 'account_name', 'account_number',
        'branch', 'swift_code', 'branch_code', 'payment_type',
        'opening_balance', 'opening_balance_date', 'current_balance', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opening_balance_date' => 'date',
            'current_balance' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
