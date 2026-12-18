<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\FinancePayment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Models\Site;
use App\Models\SiteStockBalance;
use App\Models\WastageItem;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ErpReportService
{
    public function siteStockReport(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return SiteStockBalance::query()
            ->with(['site', 'product.category', 'product.unit'])
            ->where('tenant_id', app(TenantContext::class)->getTenantId())
            ->where('company_id', app(CompanyContext::class)->getCompanyId())
            ->where('quantity', '>', 0)
            ->when(! empty($filters['site_id']), fn ($query) => $query->where('site_id', (int) $filters['site_id']))
            ->when(! empty($filters['product_id']), fn ($query) => $query->where('product_id', (int) $filters['product_id']))
            ->when(array_key_exists('permitted_site_ids', $filters), fn ($query) => $query->whereIn('site_id', $filters['permitted_site_ids']))
            ->when(! empty($filters['search']), function ($query) use ($filters): void {
                $search = trim((string) $filters['search']);
                $query->whereHas('product', fn ($product) => $product
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%"));
            })
            ->orderBy('site_id')
            ->orderBy('product_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function stockReport(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'unit'])
            ->where('products.tenant_id', app(TenantContext::class)->getTenantId())
            ->where('products.company_id', app(CompanyContext::class)->getCompanyId())
            ->leftJoin('inventory_stocks', function ($join): void {
                $join->on('inventory_stocks.product_id', '=', 'products.id')
                    ->where('inventory_stocks.tenant_id', app(TenantContext::class)->getTenantId())
                    ->where('inventory_stocks.company_id', app(CompanyContext::class)->getCompanyId());
            })
            ->select(
                'products.*',
                DB::raw('COALESCE(SUM(inventory_stocks.quantity), products.available_qty, 0) as current_qty')
            )
            ->groupBy('products.id');

        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(fn ($q) => $q->where('products.name', 'like', "%{$s}%")->orWhere('products.sku', 'like', "%{$s}%"));
        }
        if (! empty($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        }
        if (! empty($filters['only_current'])) {
            $query->havingRaw('COALESCE(SUM(inventory_stocks.quantity), products.available_qty, 0) > 0');
        }
        if (! empty($filters['only_low'])) {
            $query->where('products.low_stock_threshold', '>', 0)
                ->havingRaw('COALESCE(SUM(inventory_stocks.quantity), products.available_qty, 0) <= products.low_stock_threshold');
        }

        return $query->orderBy('products.name')->paginate($perPage);
    }

    public function dailyOrdersReport(string $startDate, string $endDate, ?int $siteId = null, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['site', 'items.product'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->latest()
            ->paginate($perPage);
    }

    public function wastageAndReturnReport(?string $from = null, ?string $to = null): array
    {
        $wastages = WastageItem::query()
            ->join('wastages', 'wastages.id', '=', 'wastage_items.wastage_id')
            ->join('products', 'products.id', '=', 'wastage_items.product_id')
            ->where('wastages.status', 'approved')
            ->where('wastage_items.adjust_stock', true)
            ->when($from && $to, fn ($q) => $q->whereBetween('wastages.wastage_date', [$from, $to]))
            ->select('products.id as product_id', 'products.name', DB::raw('SUM(wastage_items.wastage_qty) as total_wastage_qty'))
            ->groupBy('products.id', 'products.name')
            ->get();

        $returns = OrderReturnItem::query()
            ->join('order_returns', 'order_returns.id', '=', 'order_return_items.order_return_id')
            ->join('products', 'products.id', '=', 'order_return_items.product_id')
            ->where('order_returns.status', 'approved')
            ->where('order_return_items.adjust_stock', true)
            ->when($from && $to, fn ($q) => $q->whereBetween('order_returns.date', [$from, $to]))
            ->select('products.id as product_id', 'products.name', DB::raw('SUM(order_return_items.return_quantity) as total_return_qty'))
            ->groupBy('products.id', 'products.name')
            ->get();

        return ['wastages' => $wastages, 'returns' => $returns];
    }

    public function siteWiseReport(?int $siteId = null, ?string $from = null, ?string $to = null): Collection
    {
        return Order::query()
            ->join('sites', 'sites.id', '=', 'orders.site_id')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->whereNotIn('orders.status', ['cancelled', 'rejected'])
            ->when($siteId, fn ($q) => $q->where('orders.site_id', $siteId))
            ->when($from && $to, fn ($q) => $q->whereBetween(DB::raw('DATE(orders.created_at)'), [$from, $to]))
            ->select(
                'sites.id as site_id',
                'sites.name as site_name',
                DB::raw('COUNT(DISTINCT orders.id) as total_orders'),
                DB::raw('SUM(order_items.quantity) as total_quantity')
            )
            ->groupBy('sites.id', 'sites.name')
            ->get();
    }

    public function siteProductsReport(int $siteId, ?string $from = null, ?string $to = null): Collection
    {
        $ordered = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.site_id', $siteId)
            ->whereIn('orders.status', ['approved', 'outfordelivery', 'delivered'])
            ->when($from && $to, fn ($q) => $q->whereBetween(DB::raw('DATE(orders.created_at)'), [$from, $to]))
            ->select('products.id as product_id', 'products.name', DB::raw('SUM(order_items.quantity) as ordered_qty'))
            ->groupBy('products.id', 'products.name')
            ->get()
            ->keyBy('product_id');

        $returned = OrderReturnItem::query()
            ->join('order_returns', 'order_returns.id', '=', 'order_return_items.order_return_id')
            ->where('order_returns.site_id', $siteId)
            ->where('order_returns.status', 'approved')
            ->when($from && $to, fn ($q) => $q->whereBetween('order_returns.date', [$from, $to]))
            ->select('order_return_items.product_id', DB::raw('SUM(order_return_items.return_quantity) as returned_qty'))
            ->groupBy('order_return_items.product_id')
            ->pluck('returned_qty', 'product_id');

        return $ordered->map(function ($row) use ($returned) {
            $ret = (float) ($returned[$row->product_id] ?? 0);

            return [
                'product_id' => $row->product_id,
                'name' => $row->name,
                'ordered_qty' => (float) $row->ordered_qty,
                'returned_qty' => $ret,
                'net_usage_qty' => max(0.0, round((float) $row->ordered_qty - $ret, 3)),
            ];
        })->values();
    }

    public function mostOrderedMaterialReport(?int $categoryId = null): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.status', ['cancelled', 'rejected'])
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->select('products.id as product_id', 'products.name', DB::raw('SUM(order_items.quantity) as total_ordered_qty'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_ordered_qty')
            ->get();
    }

    public function supplierPurchaseReport(?int $supplierId = null): Collection
    {
        return Purchase::query()
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->leftJoin('purchase_items', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.status', '!=', 'cancelled')
            ->when($supplierId, fn ($q) => $q->where('purchases.supplier_id', $supplierId))
            ->select(
                'suppliers.id as supplier_id',
                'suppliers.name as supplier_name',
                DB::raw('COUNT(DISTINCT purchases.id) as total_purchases'),
                DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as total_qty'),
                DB::raw('COALESCE(SUM(purchase_items.line_total), 0) as total_amount')
            )
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderByDesc('total_amount')
            ->get();
    }

    public function customerWiseReport(?int $customerId = null): Collection
    {
        $customers = Customer::query()
            ->when($customerId, fn ($q) => $q->where('id', $customerId))
            ->get();

        return $customers->map(function (Customer $customer) {
            $sales = (float) SalesInvoice::query()
                ->where('customer_id', $customer->id)
                ->where('status', 'confirmed')
                ->sum('grand_total');

            $received = (float) FinancePayment::query()
                ->where('customer_id', $customer->id)
                ->where('kind', FinancePayment::KIND_CUSTOMER_RECEIPT)
                ->where('status', FinancePayment::STATUS_CONFIRMED)
                ->sum(DB::raw('amount + withholding_vat_amount + withholding_tax_amount'));

            $siteIds = Site::query()->where('customer_id', $customer->id)->pluck('id');
            $expense = $siteIds->isEmpty() ? 0.0 : (float) FinancePayment::query()
                ->whereIn('site_id', $siteIds)
                ->where('kind', FinancePayment::KIND_EXPENSE_PAYMENT)
                ->where('status', FinancePayment::STATUS_CONFIRMED)
                ->sum('amount');

            return [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'sales' => round($sales, 2),
                'received' => round($received, 2),
                'expense' => round($expense, 2),
                'outstanding' => max(0.0, round($sales - $received, 2)),
            ];
        });
    }

    public function siteBudgetProfitLoss(?int $siteId = null, ?string $from = null, ?string $to = null): Collection
    {
        $sites = Site::query()->when($siteId, fn ($q) => $q->where('id', $siteId))->get();

        return $sites->map(function (Site $site) use ($from, $to) {
            $purchases = (float) Purchase::query()
                ->where('site_id', $site->id)
                ->where('status', 'received')
                ->when($from && $to, fn ($q) => $q->whereBetween('purchase_date', [$from, $to]))
                ->sum('total_amount');

            $directOrders = (float) Order::query()
                ->where('site_id', $site->id)
                ->whereNull('generated_purchase_id')
                ->whereIn('status', ['approved', 'outfordelivery', 'delivered'])
                ->when($from && $to, fn ($q) => $q->whereBetween(DB::raw('DATE(created_at)'), [$from, $to]))
                ->sum('grand_total');

            $expenses = (float) FinancePayment::query()
                ->where('site_id', $site->id)
                ->where('kind', FinancePayment::KIND_EXPENSE_PAYMENT)
                ->where('status', FinancePayment::STATUS_CONFIRMED)
                ->when($from && $to, fn ($q) => $q->whereBetween('payment_date', [$from, $to]))
                ->sum('amount');

            $totalCost = round($purchases + $directOrders + $expenses, 2);
            $budget = (float) $site->estimated_budget;

            return [
                'site_id' => $site->id,
                'site_name' => $site->name,
                'budget' => round($budget, 2),
                'purchases' => round($purchases, 2),
                'direct_orders' => round($directOrders, 2),
                'expenses' => round($expenses, 2),
                'total_cost' => $totalCost,
                'profit_loss' => round($budget - $totalCost, 2),
            ];
        });
    }
}
