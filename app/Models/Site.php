<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Site extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'company_id',
        'code',
        'name',
        'location',
        'nearby_store',
        'client_name',
        'manager_id',
        'customer_id',
        'start_date',
        'expected_end_date',
        'expected_delivery_date',
        'estimated_budget',
        'budget_currency_code',
        'budget_exchange_rate',
        'budget_base_amount',
        'type',
        'work_type',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'contact_person',
        'contact_email',
        'contact_phone',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'expected_delivery_date' => 'date',
            'estimated_budget' => 'decimal:2',
            'budget_exchange_rate' => 'decimal:8',
            'budget_base_amount' => 'decimal:2',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'site_user')
            ->withPivot(['tenant_id', 'company_id'])
            ->withTimestamps();
    }

    public function supervisors(): BelongsToMany
    {
        return $this->managers();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'site_customer')
            ->withPivot(['tenant_id', 'company_id'])
            ->withTimestamps();
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(SiteBudget::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(SiteStockBalance::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function formattedBudget(): string
    {
        return Money::format($this->estimated_budget, $this->budget_currency_code, $this->company);
    }

    /**
     * Total budget in the company's base currency, at the rate captured when the budget was set.
     */
    public function budgetBaseAmount(): float
    {
        return round((float) $this->budget_base_amount, 2);
    }

    protected static function booted(): void
    {
        static::saving(function (Site $site): void {
            $rate = (float) $site->budget_exchange_rate > 0 ? (float) $site->budget_exchange_rate : 1.0;
            $site->budget_exchange_rate = $rate;
            $site->budget_base_amount = round((float) $site->estimated_budget * $rate, 2);
        });
    }
}
