<?php

namespace App\Services\Erp;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Site Budget Profit & Loss — parity with legacy SiteBudgetProfitLossService.
 *
 * Profit/Loss = Site Budget − Purchases (incl. VAT) − Direct Store Orders − Confirmed Site Expenses.
 */
class SiteBudgetProfitLossService
{
    /** @var list<string> */
    public const ISSUED_ORDER_STATUSES = ['approved', 'outfordelivery', 'delivered'];

    public function __construct(
        private readonly InventoryValuationService $valuationService,
    ) {}

    /**
     * @param  list<int>|null  $permittedSiteIds  When set, only these sites are included (site access).
     * @return array{
     *     sites: list<array<string, mixed>>,
     *     totals: array<string, float>,
     *     details: array{purchases: list<array<string, mixed>>, direct_orders: list<array<string, mixed>>, expenses: list<array<string, mixed>>}
     * }
     */
    public function report(Carbon $from, Carbon $to, ?int $siteId = null, ?array $permittedSiteIds = null): array
    {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $fromStart = $from->copy()->startOfDay();
        $toEnd = $to->copy()->endOfDay();

        $sitesQuery = Site::query()
            ->when($siteId, fn ($q) => $q->whereKey($siteId))
            ->when($permittedSiteIds !== null, fn ($q) => $q->whereIn('id', $permittedSiteIds))
            ->orderBy('name');

        $sites = $sitesQuery->get(['id', 'name', 'estimated_budget', 'budget_base_amount']);

        $purchases = Purchase::query()
            ->where('status', 'received')
            ->whereNotNull('site_id')
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->when($permittedSiteIds !== null, fn ($q) => $q->whereIn('site_id', $permittedSiteIds))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get([
                'id', 'site_id', 'generated_order_id', 'reference_no', 'purchase_date',
                'total_amount', 'currency', 'exchange_rate', 'base_currency_amount',
            ]);

        $convertedOrderIds = Purchase::query()
            ->whereNotNull('generated_order_id')
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->when($permittedSiteIds !== null, fn ($q) => $q->whereIn('site_id', $permittedSiteIds))
            ->pluck('generated_order_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $directOrders = Order::query()
            ->with(['items.product'])
            ->whereNotNull('site_id')
            ->whereNull('generated_purchase_id')
            ->when($convertedOrderIds !== [], fn ($q) => $q->whereNotIn('id', $convertedOrderIds))
            ->whereIn('status', self::ISSUED_ORDER_STATUSES)
            ->whereBetween('created_at', [$fromStart, $toEnd])
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->when($permittedSiteIds !== null, fn ($q) => $q->whereIn('site_id', $permittedSiteIds))
            ->orderByDesc('id')
            ->get();

        $expenses = Expense::query()
            ->with(['expenseCategory:id,name'])
            ->whereNotNull('site_id')
            ->whereBetween('expense_date', [$fromDate, $toDate])
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->when($permittedSiteIds !== null, fn ($q) => $q->whereIn('site_id', $permittedSiteIds))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $purchasesBySite = [];
        $purchaseDetails = [];
        foreach ($purchases as $purchase) {
            $sid = (int) $purchase->site_id;
            $amount = $this->purchaseDefaultAmount($purchase);
            $purchasesBySite[$sid] = ($purchasesBySite[$sid] ?? 0.0) + $amount;

            if ($siteId !== null && $sid === $siteId) {
                $purchaseDetails[] = [
                    'id' => (int) $purchase->id,
                    'number' => (string) ($purchase->reference_no ?? 'PUR-'.$purchase->id),
                    'date' => $purchase->purchase_date?->format('d/m/Y') ?? '—',
                    'amount' => $this->money($amount),
                    'order_id' => $purchase->generated_order_id ? (int) $purchase->generated_order_id : null,
                ];
            }
        }

        $wacCosts = $this->needsProductCostFallback($directOrders)
            ? $this->valuationService->currentUnitCosts()
            : [];

        $directOrdersBySite = [];
        $directOrderDetails = [];
        foreach ($directOrders as $order) {
            $sid = (int) $order->site_id;
            $amount = $this->resolveOrderAmount($order, $wacCosts);
            $directOrdersBySite[$sid] = ($directOrdersBySite[$sid] ?? 0.0) + $amount;

            if ($siteId !== null && $sid === $siteId) {
                $directOrderDetails[] = [
                    'id' => (int) $order->id,
                    'number' => (string) ($order->order_number ?? 'Order #'.$order->id),
                    'date' => $order->created_at?->format('d/m/Y') ?? '—',
                    'status' => $this->orderStatusLabel((string) $order->status),
                    'amount' => $this->money($amount),
                ];
            }
        }

        $expensesBySite = [];
        $expenseDetails = [];
        foreach ($expenses as $expense) {
            $sid = (int) $expense->site_id;
            $amount = $expense->baseAmount();
            $expensesBySite[$sid] = ($expensesBySite[$sid] ?? 0.0) + $amount;

            if ($siteId !== null && $sid === $siteId) {
                $expenseDetails[] = [
                    'id' => (int) $expense->id,
                    'number' => (string) ($expense->reference ?: 'EXP-'.$expense->id),
                    'date' => $expense->expense_date?->format('d/m/Y') ?? '—',
                    'category' => $expense->expenseCategory?->name ?: ($expense->category ?: 'Expense'),
                    'amount' => $this->money($amount),
                ];
            }
        }

        $siteRows = [];
        $totals = [
            'budget' => 0.0,
            'purchases' => 0.0,
            'direct_orders' => 0.0,
            'expenses' => 0.0,
            'total_deductions' => 0.0,
            'profit_loss' => 0.0,
        ];

        foreach ($sites as $site) {
            $sid = (int) $site->id;
            $budget = $site->budgetBaseAmount();
            $purchaseAmt = $this->money($purchasesBySite[$sid] ?? 0.0);
            $directOrderAmt = $this->money($directOrdersBySite[$sid] ?? 0.0);
            $expenseAmt = $this->money($expensesBySite[$sid] ?? 0.0);
            $deductions = $this->money($purchaseAmt + $directOrderAmt + $expenseAmt);
            $profitLoss = $this->money($budget - $deductions);

            $siteRows[] = [
                'site_id' => $sid,
                'site_name' => (string) $site->name,
                'budget' => $budget,
                'purchases' => $purchaseAmt,
                'direct_orders' => $directOrderAmt,
                'expenses' => $expenseAmt,
                'total_deductions' => $deductions,
                'profit_loss' => $profitLoss,
            ];

            $totals['budget'] += $budget;
            $totals['purchases'] += $purchaseAmt;
            $totals['direct_orders'] += $directOrderAmt;
            $totals['expenses'] += $expenseAmt;
            $totals['total_deductions'] += $deductions;
            $totals['profit_loss'] += $profitLoss;
        }

        foreach ($totals as $key => $value) {
            $totals[$key] = $this->money($value);
        }

        return [
            'sites' => $siteRows,
            'totals' => $totals,
            'details' => [
                'purchases' => $purchaseDetails,
                'direct_orders' => $directOrderDetails,
                'expenses' => $expenseDetails,
            ],
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    public function needsProductCostFallback(Collection $orders): bool
    {
        foreach ($orders as $order) {
            if ((float) ($order->grand_total ?? 0) <= 0.009 && (float) ($order->subtotal ?? 0) <= 0.009) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, float>  $wacCosts
     */
    public function resolveOrderAmount(Order $order, array $wacCosts = []): float
    {
        if ((float) ($order->grand_total ?? 0) > 0.009) {
            return $order->toDefaultAmount((float) $order->grand_total);
        }

        if ((float) ($order->subtotal ?? 0) > 0.009 || (float) ($order->other_charges ?? 0) > 0.009) {
            return $order->toDefaultAmount(
                (float) ($order->subtotal ?? 0)
                + (float) ($order->other_charges ?? 0)
                + (float) ($order->total_vat ?? 0)
            );
        }

        $total = 0.0;
        foreach ($order->items as $item) {
            $lineAmount = $item->line_total;
            if ($lineAmount !== null && (float) $lineAmount > 0) {
                $total += $order->toDefaultAmount((float) $lineAmount);

                continue;
            }

            $qty = (float) ($item->quantity ?? 0);
            $unitPrice = $item->unit_price
                ?? $item->product?->selling_price
                ?? ($wacCosts[(int) $item->product_id] ?? 0.0);
            $total += $qty * (float) $unitPrice;
        }

        return $this->money($total);
    }

    private function purchaseDefaultAmount(Purchase $purchase): float
    {
        if ($purchase->base_currency_amount !== null && (float) $purchase->base_currency_amount > 0) {
            return $this->money((float) $purchase->base_currency_amount);
        }

        return $purchase->toDefaultAmount((float) ($purchase->total_amount ?? 0));
    }

    private function orderStatusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'Approved',
            'outfordelivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }
}
