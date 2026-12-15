<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['category', 'unit'])
            ->whereIn('is_product', [0, 2]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $materials = $query->latest()->paginate(15)->withQueryString();

        return view('company.products.index', ['products' => $materials, 'isMaterialMode' => true]);
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.products.create', compact('categories', 'units', 'warehouses'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateMaterial($request, $context->getTenantId());
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['item_type'] = 'material';
        $validated['is_product'] = (int) ($validated['is_product'] ?? 0);
        $validated['conversion_rate'] = $validated['conversion_rate'] ?? 1;
        $validated['store'] = $validated['store'] ?? 'both';

        Product::create($validated);

        return redirect()->route('company.materials.index')->with('status', 'Material created successfully.');
    }

    public function edit(Product $material): View
    {
        $material->load(['images', 'stocks']);
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.products.edit', ['product' => $material, 'categories' => $categories, 'units' => $units, 'warehouses' => $warehouses]);
    }

    public function update(Request $request, Product $material, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateMaterial($request, $context->getTenantId(), $material->id);
        $validated['is_active'] = $request->boolean('is_active');
        $material->update($validated);

        return redirect()->route('company.materials.index')->with('status', 'Material updated successfully.');
    }

    public function destroy(Product $material): RedirectResponse
    {
        $material->delete();

        return redirect()->route('company.materials.index')->with('status', 'Material deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMaterial(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('tenant_id', $tenantId)],
            'is_product' => ['nullable', 'integer', Rule::in([0, 2])],
            'purchase_unit' => ['nullable', 'string', 'max:50'],
            'conversion_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'store' => ['nullable', 'string', 'max:50'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
