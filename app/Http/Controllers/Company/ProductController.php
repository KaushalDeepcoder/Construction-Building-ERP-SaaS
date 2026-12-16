<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with(['category', 'unit', 'images']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }
        if ($store = $request->input('store')) {
            $query->where('store', $store);
        }
        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();

        return view('company.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $materials = Product::query()->whereIn('is_product', [0, 2])->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.products.create', compact('categories', 'units', 'materials', 'warehouses'));
    }

    public function store(Request $request, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $this->validateProduct($request, $context->getTenantId());
        $validated['sku'] = ! empty($validated['sku']) ? $validated['sku'] : 'PRD-'.strtoupper(Str::random(6));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_product'] = (int) ($validated['is_product'] ?? 1);
        $validated['item_type'] = $validated['item_type'] ?? 'product';
        $validated['conversion_rate'] = $validated['conversion_rate'] ?? 1;
        $validated['store'] = $validated['store'] ?? 'both';
        if (array_key_exists('price', $validated) && $validated['price'] !== null) {
            $validated['purchase_price'] = $validated['purchase_price'] ?? $validated['price'];
            $validated['selling_price'] = $validated['selling_price'] ?? $validated['price'];
        }
        unset($validated['price']);
        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;
        $validated['selling_price'] = $validated['selling_price'] ?? 0;
        $validated['reorder_level'] = $validated['reorder_level'] ?? 0;

        $materials = $validated['materials'] ?? [];
        $storeStocks = $validated['store_stocks'] ?? [];
        unset($validated['materials'], $validated['store_stocks'], $validated['images'], $validated['image']);

        $validated['store_stock_settings'] = $this->buildStoreStockSettings($storeStocks);
        if (! empty($storeStocks)) {
            $validated['available_qty'] = collect($storeStocks)->sum(fn ($s) => (float) ($s['available_qty'] ?? 0));
        }

        $product = Product::create($validated);

        if (! empty($materials)) {
            $this->syncMaterials($product, $materials, $context->getTenantId(), $companyContext->getCompanyId());
        }

        $this->syncWarehouseStocks($product, $storeStocks, $context->getTenantId(), $companyContext->getCompanyId());
        $this->storeUploadedImages($request, $product, $context->getTenantId(), $companyContext->getCompanyId());

        return redirect()->route('company.products.index')->with('status', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'materials', 'stocks']);
        $categories = Category::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();
        $materials = Product::query()->whereIn('is_product', [0, 2])->where('id', '!=', $product->id)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('company.products.edit', compact('product', 'categories', 'units', 'materials', 'warehouses'));
    }

    public function update(Request $request, Product $product, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $this->validateProduct($request, $context->getTenantId(), $product->id);
        $validated['sku'] = ! empty($validated['sku']) ? $validated['sku'] : $product->sku;
        $validated['is_active'] = $request->boolean('is_active');
        if (array_key_exists('price', $validated) && $validated['price'] !== null) {
            $validated['purchase_price'] = $validated['purchase_price'] ?? $validated['price'];
            $validated['selling_price'] = $validated['selling_price'] ?? $validated['price'];
        }
        unset($validated['price']);
        $materials = $validated['materials'] ?? null;
        $storeStocks = $validated['store_stocks'] ?? [];
        unset($validated['materials'], $validated['store_stocks'], $validated['images'], $validated['image']);

        if (! empty($storeStocks)) {
            $validated['store_stock_settings'] = $this->buildStoreStockSettings($storeStocks);
            $validated['available_qty'] = collect($storeStocks)->sum(fn ($s) => (float) ($s['available_qty'] ?? 0));
        }

        $product->update($validated);

        if ($materials !== null) {
            $this->syncMaterials($product, $materials, $context->getTenantId(), $companyContext->getCompanyId());
        }

        if (! empty($storeStocks)) {
            $this->syncWarehouseStocks($product, $storeStocks, $context->getTenantId(), $companyContext->getCompanyId());
        }

        $this->storeUploadedImages($request, $product, $context->getTenantId(), $companyContext->getCompanyId());

        return redirect()->route('company.products.index')->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('company.products.index')->with('status', 'Product deleted.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        if ((int) $image->product_id === (int) $product->id) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }

        return back()->with('status', 'Image removed.');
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
     * @param  array<string, array<string, mixed>>  $storeStocks
     * @return array<string, array{low_stock_threshold: int}>
     */
    private function buildStoreStockSettings(array $storeStocks): array
    {
        $settings = [];
        foreach ($storeStocks as $code => $data) {
            $settings[$code] = [
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 0),
            ];
        }

        return $settings;
    }

    /**
     * @param  array<string, array<string, mixed>>  $storeStocks
     */
    private function syncWarehouseStocks(Product $product, array $storeStocks, int $tenantId, ?int $companyId): void
    {
        if (empty($storeStocks)) {
            return;
        }

        $warehouses = Warehouse::query()->whereIn('code', array_keys($storeStocks))->get()->keyBy('code');
        foreach ($storeStocks as $code => $data) {
            $wh = $warehouses[$code] ?? null;
            if (! $wh) {
                continue;
            }
            InventoryStock::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'warehouse_id' => $wh->id,
                    'product_id' => $product->id,
                ],
                [
                    'company_id' => $companyId,
                    'quantity' => (float) ($data['available_qty'] ?? 0),
                ]
            );
        }
    }

    private function storeUploadedImages(Request $request, Product $product, int $tenantId, ?int $companyId): void
    {
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            foreach ($product->images as $existing) {
                Storage::disk('public')->delete($existing->image_path);
                $existing->delete();
            }

            $path = $request->file('image')->store("tenants/{$tenantId}/products/{$product->id}", 'public');
            ProductImage::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'product_id' => $product->id,
                'image_path' => $path,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            return;
        }

        if (! $request->hasFile('images')) {
            return;
        }

        $sort = (int) $product->images()->max('sort_order');
        foreach ((array) $request->file('images') as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $path = $file->store("tenants/{$tenantId}/products/{$product->id}", 'public');
            ProductImage::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'product_id' => $product->id,
                'image_path' => $path,
                'is_primary' => $sort === 0,
                'sort_order' => ++$sort,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('tenant_id', $tenantId)],
            'item_type' => ['nullable', 'string', 'max:50'],
            'is_product' => ['nullable', 'integer', Rule::in([0, 1, 2])],
            'purchase_unit' => ['nullable', 'string', 'max:50'],
            'conversion_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'store' => ['nullable', 'string', 'max:50'],
            'store_manager_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'price' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'store_stocks' => ['nullable', 'array'],
            'store_stocks.*.available_qty' => ['nullable', 'numeric', 'min:0'],
            'store_stocks.*.low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'available_qty' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:2048'],
            'materials' => ['nullable', 'array'],
            'materials.*.material_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'materials.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'materials.*.unit_type' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
