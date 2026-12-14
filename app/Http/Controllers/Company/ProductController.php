<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with(['category', 'unit']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }
        if ($store = $request->input('store')) {
            $query->where('store', $store);
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        return view('company.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $materials = Product::query()->whereIn('is_product', [0, 2])->orderBy('name')->get();

        return view('company.products.create', compact('categories', 'units', 'materials'));
    }

    public function store(Request $request, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $this->validateProduct($request, $context->getTenantId());
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_product'] = (int) ($validated['is_product'] ?? 1);
        $validated['item_type'] = $validated['item_type'] ?? 'product';
        $validated['conversion_rate'] = $validated['conversion_rate'] ?? 1;
        $validated['store'] = $validated['store'] ?? 'both';

        $materials = $validated['materials'] ?? [];
        unset($validated['materials']);

        $product = Product::create($validated);

        if (! empty($materials)) {
            $this->syncMaterials($product, $materials, $context->getTenantId(), $companyContext->getCompanyId());
        }

        return redirect()->route('company.products.index')->with('status', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $materials = Product::query()->whereIn('is_product', [0, 2])->where('id', '!=', $product->id)->orderBy('name')->get();

        return view('company.products.edit', compact('product', 'categories', 'units', 'materials'));
    }

    public function update(Request $request, Product $product, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $this->validateProduct($request, $context->getTenantId(), $product->id);
        $validated['is_active'] = $request->boolean('is_active');
        $materials = $validated['materials'] ?? null;
        unset($validated['materials']);

        $product->update($validated);

        if ($materials !== null) {
            $this->syncMaterials($product, $materials, $context->getTenantId(), $companyContext->getCompanyId());
        }

        return redirect()->route('company.products.index')->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('company.products.index')->with('status', 'Product deleted.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $materials
     */
    private function syncMaterials(Product $product, array $materials, int $tenantId, ?int $companyId): void
    {
        $syncData = [];
        foreach ($materials as $row) {
            if (empty($row['material_id'])) {
                continue;
            }
            $syncData[(int) $row['material_id']] = [
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'quantity' => (float) ($row['quantity'] ?? 0),
                'unit_type' => $row['unit_type'] ?? null,
            ];
        }
        $product->materials()->sync($syncData);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('tenant_id', $tenantId)],
            'item_type' => ['nullable', 'string', 'max:50'],
            'is_product' => ['nullable', 'integer', Rule::in([0, 1, 2])],
            'purchase_unit' => ['nullable', 'string', 'max:50'],
            'conversion_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'store' => ['nullable', 'string', 'max:50'],
            'store_manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'store_stock_settings' => ['nullable', 'array'],
            'available_qty' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'materials' => ['nullable', 'array'],
            'materials.*.material_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'materials.*.unit_type' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
