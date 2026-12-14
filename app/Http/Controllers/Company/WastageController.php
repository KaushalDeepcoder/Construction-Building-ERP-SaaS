<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Site;
use App\Models\Warehouse;
use App\Models\Wastage;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WastageController extends Controller
{
    public function index(): View
    {
        $wastages = Wastage::query()->with(['warehouse', 'site', 'product'])->latest()->paginate(15);
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.wastage.index', compact('wastages', 'warehouses', 'sites', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'wastage_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordWastage($tenantId, $validated);

        return back()->with('status', 'Wastage recorded and stock deducted.');
    }
}
