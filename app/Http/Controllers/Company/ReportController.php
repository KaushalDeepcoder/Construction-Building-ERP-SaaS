<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Site;
use App\Models\Wastage;
use App\Services\CompanyContext;
use App\Services\Erp\ErpReportService;
use App\Services\Erp\InventoryReportService;
use App\Services\SiteAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Http\StreamedResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function inventoryReport(Request $request, string $report, InventoryReportService $reports, SiteAccessService $siteAccess): View
    {
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, $report, $siteAccess);
        $rows = $reports->rows($report, $filters, $company, $siteIds);
        $locations = collect(\App\Models\StockMovement::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
            ->where(fn($q)=>$q->whereNull('site_id')->orWhereIn('site_id',$siteIds))
            ->where(fn($q)=>$q->whereNull('warehouse_id')->orWhereHas('warehouse',fn($w)=>$w->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->where(fn($s)=>$s->whereNull('site_id')->orWhereIn('site_id',$siteIds))))
            ->distinct()->pluck('location'))
            ->merge(\App\Models\SiteStockBalance::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
                ->whereIn('site_id',$siteIds)->distinct()->pluck('location'))
            ->merge(\App\Models\OrderItem::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
                ->whereHas('order',fn($q)=>$q->whereIn('site_id',$siteIds))->distinct()->pluck('deduction_store'))
            ->merge(\App\Models\OrderReturnItem::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
                ->whereHas('orderReturn',fn($q)=>$q->whereIn('site_id',$siteIds))->distinct()->pluck('stock_location'))
            ->filter()->unique()->sort()->values();
        return view('company.reports.inventory', [
            'report' => $report, 'title' => InventoryReportService::REPORTS[$report],
            'rows' => $rows, 'filters' => $filters,
            'sites' => $siteAccess->queryFor($request->user(), $company)->orderBy('name')->get(),
            'products' => Product::query()->where('tenant_id', $company->tenant_id)->where('company_id', $company->id)->orderBy('name')->get(['id','name']),
            'categories' => \App\Models\Category::query()->where('tenant_id', $company->tenant_id)->where('company_id', $company->id)->orderBy('name')->get(['id','name']),
            'warehouses' => \App\Models\Warehouse::query()->where('tenant_id', $company->tenant_id)->where('company_id',$company->id)
                ->where(fn($q)=>$q->whereNull('site_id')->orWhereIn('site_id',$siteIds))->orderBy('name')->get(['id','name']),
            'units' => \App\Models\Unit::query()->where('tenant_id', $company->tenant_id)->where('company_id', $company->id)->orderBy('name')->get(['name','short_name']),
            'locations' => $locations,
            'reportOptions' => InventoryReportService::REPORTS,
        ]);
    }

    public function inventoryExport(Request $request, string $report, string $format, InventoryReportService $reports, SiteAccessService $siteAccess)
    {
        abort_unless(in_array($format, ['excel','pdf'], true), 404);
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, $report, $siteAccess);
        $rows = $reports->rows($report, $filters, $company, $siteIds);
        if ($format === 'pdf') {
            return view('company.reports.inventory-print', ['title'=>InventoryReportService::REPORTS[$report], 'rows'=>$rows, 'filters'=>$filters]);
        }
        $filename = 'inventory-'.$report.'-'.now()->format('Y-m-d_H-i-s').'.csv';
        return new StreamedResponse(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($rows->isNotEmpty()) {
                fputcsv($out, array_keys((array) $rows->first()));
                foreach ($rows as $row) fputcsv($out, array_values((array) $row));
            }
            fclose($out);
        }, 200, ['Content-Type'=>'text/csv; charset=UTF-8', 'Content-Disposition'=>'attachment; filename="'.$filename.'"']);
    }

    private function inventoryReportContext(Request $request, string $report, SiteAccessService $siteAccess): array
    {
        abort_unless(isset(InventoryReportService::REPORTS[$report]), 404);
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $siteIds = $siteAccess->queryFor($request->user(), $company)->pluck('sites.id')->map(fn($id)=>(int)$id)->all();
        $data = $request->validate([
            'search'=>['nullable','string','max:100'],
            'site_id'=>['nullable','integer',Rule::exists('sites','id')->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)],
            'product_id'=>['nullable','integer',Rule::exists('products','id')->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)],
            'category_id'=>['nullable','integer',Rule::exists('categories','id')->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)],
            'warehouse_id'=>['nullable','integer',Rule::exists('warehouses','id')->where('tenant_id',$company->tenant_id)],
            'unit_type'=>['nullable','string','max:50'], 'location'=>['nullable','string','max:100'],
            'from_date'=>['nullable','date'], 'to_date'=>['nullable','date','after_or_equal:from_date'],
            'stock_status'=>['nullable','in:all,in-stock,low,out'], 'product_type'=>['nullable','integer','in:0,1,2'],
        ]);
        if (!empty($data['site_id']) && !in_array((int)$data['site_id'],$siteIds,true)) abort(404);
        if (!empty($data['warehouse_id']) && !\App\Models\Warehouse::query()->whereKey($data['warehouse_id'])->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->where(fn($q)=>$q->whereNull('site_id')->orWhereIn('site_id',$siteIds))->exists()) abort(404);
        return [$company, $data, $siteIds];
    }

    public function index(Request $request, SiteAccessService $siteAccess): View
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $siteIds = $siteAccess->queryFor($request->user(), $company)->pluck('sites.id')->map(fn($id)=>(int)$id)->all();
        $baseCurrencyCode = $company->default_currency_code;
        $totalSales = (float) Sale::query()->where('company_id',$company->id)->whereIn('site_id',$siteIds)->sum('total_amount');
        $totalSaleReturns = (float) SaleReturn::query()->join('sales','sales.id','=','sale_returns.sale_id')
            ->where('sales.tenant_id',$company->tenant_id)->where('sales.company_id',$company->id)->whereIn('sales.site_id',$siteIds)->sum('sale_returns.total_amount');
        $totalPurchases = (float) Purchase::query()->where('company_id',$company->id)->whereIn('site_id',$siteIds)->sum(DB::raw('COALESCE(base_currency_amount, total_amount * exchange_rate)'));
        $totalPurchaseReturns = (float) PurchaseReturn::query()
            ->leftJoin('purchases', 'purchases.id', '=', 'purchase_returns.purchase_id')
            ->where('purchase_returns.tenant_id',$company->tenant_id)->where('purchases.tenant_id',$company->tenant_id)->where('purchases.company_id',$company->id)->whereIn('purchases.site_id',$siteIds)
            ->sum(DB::raw('purchase_returns.total_amount * COALESCE(purchases.exchange_rate, 1)'));
        $totalExpenses = (float) Expense::query()->where('company_id',$company->id)->whereIn('site_id',$siteIds)->sum(DB::raw('COALESCE(base_currency_amount, default_amount, amount * exchange_rate)'));
        $totalWastage = (float) Wastage::query()->where('company_id',$company->id)->whereIn('site_id',$siteIds)->sum('estimated_cost');

        $netSales = $totalSales - $totalSaleReturns;
        $netPurchases = $totalPurchases - $totalPurchaseReturns;
        $netProfit = $netSales - ($netPurchases + $totalExpenses + $totalWastage);

        $siteSummary = Site::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->whereIn('id',$siteIds)->get()->map(function (Site $site) use ($company) {
            return [
                'site' => $site,
                'sales' => (float) Sale::query()->where('company_id',$company->id)->where('site_id', $site->id)->sum('total_amount'),
                'purchases' => (float) Purchase::query()->where('company_id',$company->id)->where('site_id', $site->id)->sum(DB::raw('COALESCE(base_currency_amount, total_amount * exchange_rate)')),
                'expenses' => (float) Expense::query()->where('company_id',$company->id)->where('site_id', $site->id)->sum(DB::raw('COALESCE(base_currency_amount, default_amount, amount * exchange_rate)')),
            ];
        });

        $canSeeCompanyWideReports = $request->user()->hasRole(['company-admin','tenant_admin']);
        $customerSummary = $canSeeCompanyWideReports ? Customer::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->orderByDesc('current_balance')->take(20)->get()->map(function (Customer $c) use ($company) {
            return [
                'customer' => $c,
                'sales' => (float) Sale::query()->where('company_id',$company->id)->where('customer_id', $c->id)->sum('total_amount'),
                'payments' => (float) ErpPayment::query()->where('customer_id', $c->id)->sum('amount'),
            ];
        }) : collect();

        $siteProductSummary = PurchaseItem::query()->where('purchase_items.tenant_id',$company->tenant_id)->where('purchase_items.company_id',$company->id)
            ->join('purchases', function($join) use($company) { $join->on('purchase_items.purchase_id','=','purchases.id')->where('purchases.tenant_id',$company->tenant_id)->where('purchases.company_id',$company->id); })
            ->join('products', function($join) use($company) { $join->on('purchase_items.product_id','=','products.id')->where('products.tenant_id',$company->tenant_id)->where('products.company_id',$company->id); })
            ->leftJoin('sites', 'purchases.site_id', '=', 'sites.id')
            ->whereIn('purchases.site_id',$siteIds)
            ->select(
                DB::raw('COALESCE(sites.name, "Unassigned") as site_name'),
                'products.name as product_name',
                DB::raw('SUM(purchase_items.quantity) as total_qty'),
                DB::raw('SUM(purchase_items.line_total * purchases.exchange_rate) as total_cost')
            )
            ->groupBy('site_name', 'products.name')
            ->get();

        return view('company.reports.index', compact(
            'netSales',
            'netPurchases',
            'totalExpenses',
            'totalWastage',
            'netProfit',
            'baseCurrencyCode',
            'siteSummary',
            'customerSummary',
            'siteProductSummary'
        ));
    }

    public function stockReport(Request $request, InventoryReportService $reports, SiteAccessService $siteAccess): JsonResponse
    {
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, 'stock', $siteAccess);
        return response()->json($reports->rows('stock', $filters, $company, $siteIds));
    }

    public function siteStock(Request $request, ErpReportService $reports, SiteAccessService $siteAccess): View
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $siteIds = $siteAccess->queryFor($request->user(), $company)->pluck('sites.id')->map(fn ($id) => (int) $id)->all();
        $companyId = $company->id;
        $validated = $request->validate([
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')->where('company_id', $companyId)],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        if (! empty($validated['site_id']) && ! in_array((int) $validated['site_id'], $siteIds, true)) {
            abort(404);
        }

        return view('company.reports.site-stock', [
            'balances' => $reports->siteStockReport($validated + ['permitted_site_ids' => $siteIds]),
            'sites' => $siteAccess->queryFor($request->user(), $company)->orderBy('name')->get(),
            'products' => Product::query()->where('company_id', $companyId)->orderBy('name')->get(),
            'filters' => $validated,
        ]);
    }

    public function dailyOrders(Request $request, ErpReportService $reports): JsonResponse
    {
        $start = $request->input('start_date', now()->toDateString());
        $end = $request->input('end_date', now()->toDateString());

        return response()->json($reports->dailyOrdersReport($start, $end, $request->integer('site_id') ?: null));
    }

    public function wastageAndReturn(Request $request): JsonResponse
    {
        $inventory = app(InventoryReportService::class);
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, 'wastage-return', app(SiteAccessService::class));
        return response()->json($inventory->rows('wastage-return', $filters, $company, $siteIds));
    }

    public function siteWise(Request $request): JsonResponse
    {
        $inventory = app(InventoryReportService::class);
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, 'site-stock', app(SiteAccessService::class));
        return response()->json($inventory->rows('site-stock', $filters, $company, $siteIds));
    }

    public function siteProducts(Request $request): JsonResponse
    {
        $request->validate(['site_id' => ['required', 'integer']]);
        $inventory = app(InventoryReportService::class);
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, 'site-products', app(SiteAccessService::class));
        return response()->json($inventory->rows('site-products', $filters, $company, $siteIds));
    }

    public function mostOrderedMaterial(Request $request): JsonResponse
    {
        $inventory = app(InventoryReportService::class);
        [$company, $filters, $siteIds] = $this->inventoryReportContext($request, 'most-ordered', app(SiteAccessService::class));
        return response()->json($inventory->rows('most-ordered', $filters, $company, $siteIds));
    }

    public function supplierPurchase(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->supplierPurchaseReport($request->integer('supplier_id') ?: null));
    }

    public function customerWise(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->customerWiseReport($request->integer('customer_id') ?: null));
    }

    public function profitLoss(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->siteBudgetProfitLoss($request->integer('site_id') ?: null, $request->input('from'), $request->input('to')));
    }
}
