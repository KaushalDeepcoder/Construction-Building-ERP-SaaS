@extends('layouts.app')

@section('content')
@php
    $isMat = request()->routeIs('company.materials.*');
    $managedStores = ($warehouses ?? collect())->isNotEmpty()
        ? $warehouses
        : collect([
            (object) ['code' => 'hardware_store', 'name' => 'Hardware Store', 'is_island' => false],
            (object) ['code' => 'workshop_store', 'name' => 'Workshop Store', 'is_island' => false],
        ]);
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $isMat ? 'Add Material' : 'Add Product' }}</h1>
        <a href="{{ $isMat ? route('company.materials.index') : route('company.products.index') }}" class="text-sm text-gray-500">&larr; Back</a>
    </div>

    <form method="POST"
          action="{{ $isMat ? route('company.materials.store') : route('company.products.store') }}"
          enctype="multipart/form-data"
          class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="hidden" name="store" value="{{ old('store', 'both') }}" />

        {{-- Row 1: Product Name, Category, Selling Price --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-sm font-medium">{{ $isMat ? 'Material Name' : 'Product Name' }} *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter product name" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">SKU</label>
                <input type="text" name="sku" value="{{ old('sku') }}" placeholder="Auto-generated if blank" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Category</label>
                <select name="category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Category</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Row 2: Units, Conversion, Pricing --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="mb-1 block text-sm font-medium">Sale Unit (Stock)</label>
                <select name="unit_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Sale Unit</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected(old('unit_id') == $u->id)>{{ $u->name }} ({{ $u->short_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Purchase Unit</label>
                <input type="text" name="purchase_unit" value="{{ old('purchase_unit') }}" placeholder="e.g. Pallet, Box" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Conversion Rate</label>
                <input type="number" step="0.0001" min="0.0001" name="conversion_rate" value="{{ old('conversion_rate', 1) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Purchase Price</label>
                <input type="number" step="0.01" min="0" name="purchase_price" value="{{ old('purchase_price', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Selling Price</label>
                <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>

        {{-- Store-wise Stock Management + Product Images (matching existing ERP layout) --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="lg:col-span-8 rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <h2 class="mb-3 border-b border-gray-200 pb-2 text-sm font-semibold dark:border-gray-800">Stock Management (Store-Wise)</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($managedStores as $st)
                        <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900/50">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-sm font-semibold">{{ $st->name }}</span>
                                <span class="text-xs text-gray-500">{{ ($st->is_island ?? false) ? 'Island Store' : 'Main Store' }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-1 block text-xs text-gray-600 dark:text-gray-400">Available Quantity</label>
                                    <input type="number" step="0.001" min="0" name="store_stocks[{{ $st->code }}][available_qty]" value="{{ old("store_stocks.{$st->code}.available_qty", 0) }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs text-gray-600 dark:text-gray-400">Low Stock Threshold</label>
                                    <input type="number" step="1" min="0" name="store_stocks[{{ $st->code }}][low_stock_threshold]" value="{{ old("store_stocks.{$st->code}.low_stock_threshold", 0) }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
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
            </div>
        </div>

        {{-- Connected Materials (BOM) --}}
        @if (!$isMat && ($materials ?? collect())->isNotEmpty())
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold">Connected Materials (BOM)</h2>
                <button type="button" onclick="addMaterialRow()" class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium hover:bg-gray-50 dark:border-gray-700">+ Add Material</button>
            </div>
            <div id="bom-materials-list" class="space-y-2">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <select name="materials[0][material_id]" class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Material</option>
                        @foreach ($materials as $mat)
                            <option value="{{ $mat->id }}">{{ $mat->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.001" min="0" name="materials[0][quantity]" placeholder="Quantity" class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                    <input type="text" name="materials[0][unit_type]" placeholder="Unit (e.g. kg, pcs)" class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                </div>
            </div>
        </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Product / Material Mode</label>
                <select name="is_product" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="1" @selected(old('is_product', $isMat ? '0' : '1') == '1')>Material as Product</option>
                    <option value="0" @selected(old('is_product', $isMat ? '0' : '1') == '0')>Material Only</option>
                    <option value="2" @selected(old('is_product') == '2')>Material + Product</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Store Scope</label>
                <select name="store" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="both">Both (Hardware & Workshop)</option>
                    <option value="hardware_store">Hardware Store</option>
                    <option value="workshop_store">Workshop Store</option>
                    <option value="lpo">LPO</option>
                    <option value="island_store">Island Store</option>
                </select>
            </div>
            <div class="flex items-center pt-6">
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300" /> Active</label>
            </div>
        </div>

        <div><label class="mb-1 block text-sm font-medium">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description') }}</textarea></div>

        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">{{ $isMat ? 'Create Material' : 'Create Product' }}</button></div>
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
let bomIdx = 1;
function addMaterialRow() {
    const list = document.getElementById('bom-materials-list');
    if (!list) return;
    const first = list.firstElementChild.cloneNode(true);
    first.querySelectorAll('select, input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${bomIdx}]`);
        el.value = '';
    });
    bomIdx++;
    list.appendChild(first);
}
</script>
@endsection
