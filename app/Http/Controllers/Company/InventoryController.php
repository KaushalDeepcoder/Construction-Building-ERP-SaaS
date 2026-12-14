<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = InventoryStock::query()->with(['warehouse', 'product.unit']);

        if ($warehouseId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }

        $stocks = $query->paginate(20)->withQueryString();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return view('company.inventory.index', compact('stocks', 'warehouses', 'products'));
    }

    public function adjust(Request $request): RedirectResponse
    {
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0'],
        ]);

        InventoryStock::query()->updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'warehouse_id' => $validated['warehouse_id'],
                'product_id' => $validated['product_id'],
            ],
            ['quantity' => $validated['quantity']]
        );

        return back()->with('status', 'Inventory stock updated.');
    }
}
