<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'decimal_places',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function companyCurrencies(): HasMany
    {
        return $this->hasMany(CompanyCurrency::class);
    }

    public function formatAmount(float|int|string|null $amount): string
    {
        $numeric = (float) ($amount ?? 0);
        $decimals = max(0, min(4, (int) $this->decimal_places));

        return $this->symbol.' '.number_format($numeric, $decimals);
    }
}
