<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A cost-head slice of a site's total budget. Allocations are in the company's base currency;
 * actual spending is always derived from source documents (see SiteFinanceService), not stored.
 */
class SiteBudget extends Model
{
    use BelongsToCompany, BelongsToTenant, HasFactory;

    /** Purchases and direct store orders delivered to the site. */
    public const HEAD_MATERIALS = 'materials';

    /** Site expenses of one category (or, for older rows without a category, of the same category text). */
    public const HEAD_EXPENSE = 'expense';

    public const HEAD_TYPES = [
        self::HEAD_MATERIALS => 'Materials (purchases & store orders)',
        self::HEAD_EXPENSE => 'Expense category',
    ];

    protected $fillable = [
        'tenant_id', 'company_id', 'site_id', 'head_type', 'expense_category_id', 'cost_head',
        'allocated_amount', 'spent_amount', 'currency_code', 'notes',
    ];

    protected function casts(): array
    {
        return ['allocated_amount' => 'decimal:2', 'spent_amount' => 'decimal:2'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function isMaterials(): bool
    {
        return $this->head_type === self::HEAD_MATERIALS;
    }
}
