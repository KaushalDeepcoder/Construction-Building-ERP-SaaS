<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseTransferController extends Controller
{
    public function index(): View
    {
        $transfers = WarehouseTransfer::query()->with(['fromWarehouse', 'toWarehouse', 'product'])->latest()->paginate(15);
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.warehouse_transfers.index', compact('transfers', 'warehouses', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'reference_no' => ['required', 'string', 'max:60', Rule::unique('warehouse_transfers', 'reference_no')->where('tenant_id', $tenantId)],
            'from_warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'to_warehouse_id' => ['required', 'different:from_warehouse_id', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->transferStock($tenantId, $validated, $request->user()->id);

        return back()->with('status', 'Warehouse stock transferred successfully.');
    }
}
