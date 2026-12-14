<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(): View
    {
        $purchases = Purchase::query()->with(['supplier', 'warehouse', 'site'])->latest()->paginate(15);
        $suppliers = Supplier::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.purchases.index', compact('purchases', 'suppliers', 'warehouses', 'sites', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('purchases', 'reference_no')->where('tenant_id', $tenantId)],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ledger->recordPurchase($tenantId, $validated, $request->user()->id);

        return back()->with('status', 'Purchase recorded and stock updated.');
    }
}
