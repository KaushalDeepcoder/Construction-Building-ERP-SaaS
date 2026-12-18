<?php

namespace App\Services\Erp;

use App\Models\ExpenseCategory;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Services\CompanyContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cost-head allocations of a site's total budget. The sum of a site's allocations may never exceed
 * the site's total budget (both in the company's base currency).
 */
class SiteBudgetService
{
    /**
     * @param  array{head_type: string, expense_category_id?: int|string|null, cost_head?: string|null, allocated_amount: float|int|string, notes?: string|null}  $values
     */
    public function save(Site $site, array $values, ?SiteBudget $head = null): SiteBudget
    {
        return DB::transaction(function () use ($site, $values, $head): SiteBudget {
            $site = Site::query()->lockForUpdate()->findOrFail($site->id);
            $type = (string) $values['head_type'];
            if (! array_key_exists($type, SiteBudget::HEAD_TYPES)) {
                throw ValidationException::withMessages(['head_type' => 'Select a valid cost head type.']);
            }

            $categoryId = null;
            $label = trim((string) ($values['cost_head'] ?? ''));
            if ($type === SiteBudget::HEAD_EXPENSE) {
                $category = empty($values['expense_category_id']) ? null : ExpenseCategory::query()->find($values['expense_category_id']);
                if (! $category) {
                    throw ValidationException::withMessages(['expense_category_id' => 'Select the expense category this budget covers.']);
                }
                $categoryId = (int) $category->id;
                $label = $category->name;
            } else {
                $label = $label !== '' ? $label : 'Materials';
            }

            $duplicate = SiteBudget::query()
                ->where('site_id', $site->id)
                ->where('head_type', $type)
                ->when($type === SiteBudget::HEAD_EXPENSE, fn ($q) => $q->where('expense_category_id', $categoryId))
                ->when($head, fn ($q) => $q->whereKeyNot($head->id))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    $type === SiteBudget::HEAD_EXPENSE ? 'expense_category_id' : 'head_type' => "{$site->name} already has a budget for {$label}. Edit that one instead.",
                ]);
            }

            $amount = round((float) $values['allocated_amount'], 2);
            $available = round($site->budgetBaseAmount() - $this->allocatedTotal($site, $head?->id), 2);
            if ($amount - $available > 0.009) {
                throw ValidationException::withMessages([
                    'allocated_amount' => 'Only '.number_format(max(0.0, $available), 2).' of the site budget is still unallocated.',
                ]);
            }

            $head ??= new SiteBudget(['site_id' => $site->id]);
            $head->fill([
                'head_type' => $type,
                'expense_category_id' => $categoryId,
                'cost_head' => $label,
                'allocated_amount' => $amount,
                'currency_code' => app(CompanyContext::class)->getCompany()?->default_currency_code ?? $head->currency_code,
                'notes' => $values['notes'] ?? null,
            ]);
            $head->save();

            return $head;
        });
    }

    public function allocatedTotal(Site $site, ?int $exceptHeadId = null): float
    {
        return round((float) SiteBudget::query()
            ->where('site_id', $site->id)
            ->when($exceptHeadId, fn ($q) => $q->whereKeyNot($exceptHeadId))
            ->sum('allocated_amount'), 2);
    }

    public function assertBudgetCoversAllocations(Site $site, float $newBudgetBase): void
    {
        $allocated = $site->exists ? $this->allocatedTotal($site) : 0.0;
        if ($allocated - $newBudgetBase > 0.009) {
            throw ValidationException::withMessages([
                'estimated_budget' => 'Cost heads already allocate '.number_format($allocated, 2).' of this budget. Reduce them first.',
            ]);
        }
    }
}
