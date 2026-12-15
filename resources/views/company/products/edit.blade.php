@extends('layouts.app')

@section('content')
@php
    $isMat = request()->routeIs('company.materials.*');
    $managedStores = ($warehouses ?? collect())->isNotEmpty()
        ? $warehouses
        : collect([
            (object) ['id' => null, 'code' => 'hardware_store', 'name' => 'Hardware Store', 'is_island' => false],
            (object) ['id' => null, 'code' => 'workshop_store', 'name' => 'Workshop Store', 'is_island' => false],
        ]);
    $stockByWh = $product->stocks->keyBy('warehouse_id');
    $storeSettings = $product->store_stock_settings ?? [];
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $isMat ? 'Edit Material' : 'Edit Product' }}</h1>
        <a href="{{ $isMat ? route('company.materials.index') : route('company.products.index') }}" class="text-sm text-gray-500">&larr; Back</a>
    </div>

    <form method="POST"
          action="{{ $isMat ? route('company.materials.update', $product) : route('company.products.update', $product) }}"
          enctype="multipart/form-data"
          class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-sm font-medium">{{ $isMat ? 'Material Name' : 'Product Name' }} *</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">SKU *</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Category</label>
                <select name="category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Category</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="mb-1 block text-sm font-medium">Sale Unit (Stock)</label>
                <select name="unit_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Sale Unit</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected(old('unit_id', $product->unit_id) == $u->id)>{{ $u->name }} ({{ $u->short_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Purchase Unit</label>
                <input type="text" name="purchase_unit" value="{{ old('purchase_unit', $product->purchase_unit) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Conversion Rate</label>
                <input type="number" step="0.0001" min="0.0001" name="conversion_rate" value="{{ old('conversion_rate', $product->conversion_rate ?? 1) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Purchase Price</label>
                <input type="number" step="0.01" min="0" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Selling Price</label>
                <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="lg:col-span-8 rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <h2 class="mb-3 border-b border-gray-200 pb-2 text-sm font-semibold dark:border-gray-800">Stock Management (Store-Wise)</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($managedStores as $st)
                        @php
                            $qty = old("store_stocks.{$st->code}.available_qty", ($st->id && isset($stockByWh[$st->id])) ? $stockByWh[$st->id]->quantity : 0);
                            $thresh = old("store_stocks.{$st->code}.low_stock_threshold", $storeSettings[$st->code]['low_stock_threshold'] ?? $product->low_stock_threshold ?? 0);
                        @endphp
                        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900/50">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-sm font-semibold">{{ $st->name }}</span>
                                <span class="text-xs text-gray-500">{{ ($st->is_island ?? false) ? 'Island Store' : 'Main Store' }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-1 block text-xs text-gray-600 dark:text-gray-400">Available Quantity</label>
                                    <input type="number" step="0.001" min="0" name="store_stocks[{{ $st->code }}][available_qty]" value="{{ $qty }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs text-gray-600 dark:text-gray-400">Low Stock Threshold</label>
                                    <input type="number" step="1" min="0" name="store_stocks[{{ $st->code }}][low_stock_threshold]" value="{{ $thresh }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <label class="mb-2 block text-sm font-semibold">Product Images</label>
                <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 p-4 text-center hover:border-brand-500 dark:border-gray-700">
                    <span class="text-sm font-medium text-brand-500">Upload Images</span>
                    <span class="mt-1 text-xs text-gray-400">PNG, JPG up to 2MB (multiple)</span>
                    <input type="file" name="images[]" accept="image/*" multiple class="hidden" onchange="previewProductImages(this)" />
                </label>
                <div id="product-images-preview" class="mt-3 flex flex-wrap gap-2"></div>
                @if ($product->images->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($product->images as $img)
                            <div class="relative">
                                <img src="{{ asset('storage/' . $img->image_path) }}" class="h-16 w-16 rounded-lg border object-cover" alt="" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Product / Material Mode</label>
                <select name="is_product" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="1" @selected(old('is_product', $product->is_product) == 1)>Material as Product</option>
                    <option value="0" @selected(old('is_product', $product->is_product) == 0)>Material Only</option>
                    <option value="2" @selected(old('is_product', $product->is_product) == 2)>Material + Product</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Store Scope</label>
                <select name="store" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach (['both' => 'Both (Hardware & Workshop)', 'hardware_store' => 'Hardware Store', 'workshop_store' => 'Workshop Store', 'lpo' => 'LPO', 'island_store' => 'Island Store'] as $val => $lbl)
                        <option value="{{ $val }}" @selected(old('store', $product->store) === $val)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center pt-6">
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-gray-300" /> Active</label>
            </div>
        </div>

        <div><label class="mb-1 block text-sm font-medium">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description', $product->description) }}</textarea></div>

        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Update</button></div>
    </form>
</div>

<script>
function previewProductImages(input) {
    const wrap = document.getElementById('product-images-preview');
    wrap.innerHTML = '';
    Array.from(input.files || []).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'h-16 w-16 rounded-lg border object-cover';
            wrap.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}
</script>
@endsection
