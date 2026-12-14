<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $context): View
    {
        $tenant = $context->getTenant();
        $subscription = $tenant->latestSubscription()->with('plan')->first();

        $stats = [
            'sites' => Site::query()->count(),
            'active_sites' => Site::query()->where('status', 'active')->count(),
            'customers' => Customer::query()->count(),
            'suppliers' => Supplier::query()->count(),
            'products' => Product::query()->count(),
            'warehouses' => Warehouse::query()->count(),
            'users' => $tenant->users()->where('is_super_admin', false)->count(),
            'low_stock_items' => InventoryStock::query()
                ->join('products', 'inventory_stocks.product_id', '=', 'products.id')
                ->whereColumn('inventory_stocks.quantity', '<=', 'products.reorder_level')
                ->count(),
        ];

        $recentSites = Site::query()->latest()->take(5)->get();

        return view('company.dashboard', compact('tenant', 'subscription', 'stats', 'recentSites'));
    }
}
