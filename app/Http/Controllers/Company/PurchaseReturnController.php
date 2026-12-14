<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(): View
    {
        $returns = PurchaseReturn::query()->with(['supplier', 'warehouse', 'product'])->latest()->paginate(15);
        $suppliers = Supplier::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.purchase_returns.index', compact('returns', 'suppliers', 'warehouses', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('purchase_returns', 'reference_no')->where('tenant_id', $tenantId)],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordPurchaseReturn($tenantId, $validated);

        return back()->with('status', 'Purchase return recorded and stock deducted.');
    }
}
