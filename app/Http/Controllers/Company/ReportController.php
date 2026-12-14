<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Site;
use App\Models\Wastage;
use App\Services\Erp\ErpReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $totalSales = (float) Sale::query()->sum('total_amount');
        $totalSaleReturns = (float) SaleReturn::query()->sum('total_amount');
        $totalPurchases = (float) Purchase::query()->sum('total_amount');
        $totalPurchaseReturns = (float) PurchaseReturn::query()->sum('total_amount');
        $totalExpenses = (float) Expense::query()->sum('amount');
        $totalWastage = (float) Wastage::query()->sum('estimated_cost');

        $netSales = $totalSales - $totalSaleReturns;
        $netPurchases = $totalPurchases - $totalPurchaseReturns;
        $netProfit = $netSales - ($netPurchases + $totalExpenses + $totalWastage);

        $siteSummary = Site::query()->get()->map(function (Site $site) {
            return [
                'site' => $site,
                'sales' => (float) Sale::query()->where('site_id', $site->id)->sum('total_amount'),
                'purchases' => (float) Purchase::query()->where('site_id', $site->id)->sum('total_amount'),
                'expenses' => (float) Expense::query()->where('site_id', $site->id)->sum('amount'),
            ];
        });

        $customerSummary = Customer::query()->orderByDesc('current_balance')->take(20)->get()->map(function (Customer $c) {
            return [
                'customer' => $c,
                'sales' => (float) Sale::query()->where('customer_id', $c->id)->sum('total_amount'),
                'payments' => (float) ErpPayment::query()->where('customer_id', $c->id)->sum('amount'),
            ];
        });

        $siteProductSummary = PurchaseItem::query()
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->join('products', 'purchase_items.product_id', '=', 'products.id')
            ->leftJoin('sites', 'purchases.site_id', '=', 'sites.id')
            ->select(
                DB::raw('COALESCE(sites.name, "Unassigned") as site_name'),
                'products.name as product_name',
                DB::raw('SUM(purchase_items.quantity) as total_qty'),
                DB::raw('SUM(purchase_items.line_total) as total_cost')
            )
            ->groupBy('site_name', 'products.name')
            ->get();

        return view('company.reports.index', compact(
            'netSales',
            'netPurchases',
            'totalExpenses',
            'totalWastage',
            'netProfit',
            'siteSummary',
            'customerSummary',
            'siteProductSummary'
        ));
    }

    public function stockReport(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->stockReport($request->all()));
    }

    public function dailyOrders(Request $request, ErpReportService $reports): JsonResponse
    {
        $start = $request->input('start_date', now()->toDateString());
        $end = $request->input('end_date', now()->toDateString());

        return response()->json($reports->dailyOrdersReport($start, $end, $request->integer('site_id') ?: null));
    }

    public function wastageAndReturn(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->wastageAndReturnReport($request->input('from_date'), $request->input('to_date')));
    }

    public function siteWise(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->siteWiseReport($request->integer('site_id') ?: null, $request->input('from_date'), $request->input('to_date')));
    }

    public function siteProducts(Request $request, ErpReportService $reports): JsonResponse
    {
        $request->validate(['site_id' => ['required', 'integer']]);

        return response()->json($reports->siteProductsReport($request->integer('site_id'), $request->input('from_date'), $request->input('to_date')));
    }

    public function mostOrderedMaterial(Request $request, ErpReportService $reports): JsonResponse
    {
        return response()->json($reports->mostOrderedMaterialReport($request->integer('category_id') ?: null));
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
