<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\Warehouse;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function index(): View
    {
        $returns = SaleReturn::query()->with(['customer', 'warehouse', 'product'])->latest()->paginate(15);
        $customers = Customer::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.sale_returns.index', compact('returns', 'customers', 'warehouses', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('sale_returns', 'reference_no')->where('tenant_id', $tenantId)],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordSaleReturn($tenantId, $validated);

        return back()->with('status', 'Sale return recorded and stock restored.');
    }
}
