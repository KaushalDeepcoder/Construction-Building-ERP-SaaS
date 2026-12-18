<?php

namespace App\Services\Erp;

use App\Models\CashInHand;
use App\Models\Expense;
use App\Models\InvoiceSettlement;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Site;
use App\Models\SiteBudget;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only financial position of sites, in the company's base currency:
 * budget vs. actual cost (same rules as the Site P&L), customer billing, supplier dues and cash held.
 */
class SiteFinanceService
{
    public function __construct(
        private readonly SiteBudgetProfitLossService $profitLoss,
        private readonly CashInHandService $cashInHand,
    ) {}

    /**
     * Lifetime overview per site.
     *
     * @param  list<int>  $siteIds
     * @return array<int, array<string, mixed>>
     */
    public function overview(array $siteIds): array
    {
        $siteIds = array_values(array_unique(array_map('intval', $siteIds)));
        if ($siteIds === []) {
            return [];
        }

        $sites = Site::query()->whereIn('id', $siteIds)->get()->keyBy('id');
        $costs = collect($this->profitLoss->report(Carbon::create(1900, 1, 1), Carbon::create(2999, 12, 31), null, $siteIds)['sites'])
            ->keyBy('site_id');
        $allocated = SiteBudget::query()->whereIn('site_id', $siteIds)
            ->groupBy('site_id')->selectRaw('site_id, SUM(allocated_amount) as total')->pluck('total', 'site_id');
        $billing = $this->customerBilling($siteIds);
        $dues = $this->supplierDues($siteIds);
        $cash = $this->cashBySite($siteIds);

        $result = [];
        foreach ($sites as $id => $site) {
            $cost = $costs->get($id, []);
            $budget = $site->budgetBaseAmount();
            $spent = round((float) ($cost['total_deductions'] ?? 0), 2);

            $result[(int) $id] = [
                'budget' => $budget,
                'allocated' => round((float) ($allocated[$id] ?? 0), 2),
                'unallocated' => round($budget - (float) ($allocated[$id] ?? 0), 2),
                'purchases' => round((float) ($cost['purchases'] ?? 0), 2),
                'direct_orders' => round((float) ($cost['direct_orders'] ?? 0), 2),
                'expenses' => round((float) ($cost['expenses'] ?? 0), 2),
                'spent' => $spent,
                'remaining' => round($budget - $spent, 2),
                'used_percent' => $budget > 0 ? round($spent / $budget * 100, 1) : null,
                'billed' => $billing[$id]['billed'] ?? 0.0,
                'received' => $billing[$id]['received'] ?? 0.0,
                'receivable' => round(($billing[$id]['billed'] ?? 0.0) - ($billing[$id]['received'] ?? 0.0), 2),
                'supplier_billed' => $dues[$id]['billed'] ?? 0.0,
                'supplier_paid' => $dues[$id]['paid'] ?? 0.0,
                'payable' => round(($dues[$id]['billed'] ?? 0.0) - ($dues[$id]['paid'] ?? 0.0), 2),
                'cash_given' => $cash[$id]['given'] ?? 0.0,
                'cash_spent' => $cash[$id]['spent'] ?? 0.0,
                'cash_held' => $cash[$id]['held'] ?? 0.0,
            ];
        }

        return $result;
    }

    /**
     * Allocated vs. actual per cost head, plus whatever was spent outside any head.
     * Each expense counts against one head only (the oldest matching one).
     *
     * @return list<array{head: ?SiteBudget, label: string, type: string, allocated: float, actual: float, remaining: ?float, used_percent: ?float}>
     */
    public function costHeads(Site $site, ?array $overview = null): array
    {
        $overview ??= $this->overview([$site->id])[$site->id];
        $heads = SiteBudget::query()->with('expenseCategory')->where('site_id', $site->id)->orderBy('id')->get();

        $materialsActual = round($overview['purchases'] + $overview['direct_orders'], 2);
        $expenseActual = [];
        $unbudgetedExpenses = 0.0;
        foreach (Expense::query()->where('site_id', $site->id)->get() as $expense) {
            $head = $heads->first(fn (SiteBudget $h) => $h->head_type === SiteBudget::HEAD_EXPENSE && (
                $h->expense_category_id
                    ? (int) $h->expense_category_id === (int) $expense->expense_category_id
                    : strcasecmp((string) $h->cost_head, (string) $expense->category) === 0
            ));
            if ($head) {
                $expenseActual[$head->id] = ($expenseActual[$head->id] ?? 0.0) + $expense->baseAmount();
            } else {
                $unbudgetedExpenses += $expense->baseAmount();
            }
        }

        $rows = [];
        $materialsCounted = false;
        foreach ($heads as $head) {
            if ($head->isMaterials()) {
                $actual = $materialsCounted ? 0.0 : $materialsActual;
                $materialsCounted = true;
            } else {
                $actual = round($expenseActual[$head->id] ?? 0.0, 2);
            }
            $allocated = round((float) $head->allocated_amount, 2);
            $rows[] = [
                'head' => $head,
                'label' => (string) $head->cost_head,
                'type' => SiteBudget::HEAD_TYPES[$head->head_type] ?? ucfirst((string) $head->head_type),
                'allocated' => $allocated,
                'actual' => $actual,
                'remaining' => round($allocated - $actual, 2),
                'used_percent' => $allocated > 0 ? round($actual / $allocated * 100, 1) : null,
            ];
        }

        $unbudgeted = round($unbudgetedExpenses + ($materialsCounted ? 0.0 : $materialsActual), 2);
        if ($unbudgeted > 0.009) {
            $rows[] = [
                'head' => null,
                'label' => 'Not in any cost head',
                'type' => $materialsCounted ? 'Expenses' : 'Materials & expenses',
                'allocated' => 0.0,
                'actual' => $unbudgeted,
                'remaining' => null,
                'used_percent' => null,
            ];
        }

        return $rows;
    }

    /**
     * Orders billed to customers for each site and what was received against them.
     *
     * @param  list<int>  $siteIds
     * @return array<int, array{billed: float, received: float}>
     */
    private function customerBilling(array $siteIds): array
    {
        $orders = Order::query()
            ->whereIn('site_id', $siteIds)
            ->where('is_lpo', false)
            ->whereNotIn('status', PartyLedgerService::NON_BILLABLE_ORDER_STATUSES)
            ->get(['id', 'site_id', 'grand_total', 'currency', 'exchange_rate']);

        return $this->settledBySite($orders, 'order', fn (Order $o) => $o->toDefaultAmount((float) $o->grand_total), 'billed', 'received');
    }

    /**
     * Supplier purchases for each site and what was paid against them.
     *
     * @param  list<int>  $siteIds
     * @return array<int, array{billed: float, paid: float}>
     */
    private function supplierDues(array $siteIds): array
    {
        $purchases = Purchase::query()
            ->whereIn('site_id', $siteIds)
            ->whereNotIn('status', PartyLedgerService::NON_PAYABLE_PURCHASE_STATUSES)
            ->get(['id', 'site_id', 'total_amount', 'currency', 'exchange_rate']);

        return $this->settledBySite($purchases, 'product_purchase', fn (Purchase $p) => $p->toDefaultAmount((float) $p->total_amount), 'billed', 'paid');
    }

    /**
     * @param  Collection<int, Order|Purchase>  $documents
     * @return array<int, array<string, float>>
     */
    private function settledBySite(Collection $documents, string $sourceType, callable $total, string $billedKey, string $settledKey): array
    {
        $settled = $documents->isEmpty() ? collect() : InvoiceSettlement::query()
            ->where('source_type', $sourceType)
            ->whereIn('source_id', $documents->pluck('id'))
            ->groupBy('source_id')
            ->selectRaw('source_id, SUM(amount) as total')
            ->pluck('total', 'source_id');

        $result = [];
        foreach ($documents as $doc) {
            $sid = (int) $doc->site_id;
            $result[$sid] ??= [$billedKey => 0.0, $settledKey => 0.0];
            $result[$sid][$billedKey] = round($result[$sid][$billedKey] + $total($doc), 2);
            $result[$sid][$settledKey] = round($result[$sid][$settledKey] + (float) ($settled[$doc->id] ?? 0), 2);
        }

        return $result;
    }

    /**
     * @param  list<int>  $siteIds
     * @return array<int, array{given: float, spent: float, held: float}>
     */
    private function cashBySite(array $siteIds): array
    {
        $holders = CashInHand::query()->whereIn('site_id', $siteIds)->get(['id', 'site_id', 'current_balance']);
        $totals = $this->cashInHand->holderTotals($holders->pluck('id')->map(fn ($id) => (int) $id)->all());

        $result = [];
        foreach ($holders as $holder) {
            $sid = (int) $holder->site_id;
            $result[$sid] ??= ['given' => 0.0, 'spent' => 0.0, 'held' => 0.0];
            $result[$sid]['given'] = round($result[$sid]['given'] + $totals[$holder->id]['given'], 2);
            $result[$sid]['spent'] = round($result[$sid]['spent'] + $totals[$holder->id]['spent'], 2);
            $result[$sid]['held'] = round($result[$sid]['held'] + (float) $holder->current_balance, 2);
        }

        return $result;
    }
}
