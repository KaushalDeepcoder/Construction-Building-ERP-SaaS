@php
    $isEdit = isset($product);
    $currentPrice = old('price', $isEdit ? ($product->selling_price ?? $product->purchase_price ?? 0) : 0);
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label class="mb-1 block text-sm font-medium">Product Name *</label>
            <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required placeholder="Enter product name" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Category</label>
            <select name="category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">Select Category</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Unit (Stock)</label>
            <select name="unit_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">Select Unit</option>
                @foreach ($units as $u)
                    <option value="{{ $u->id }}" @selected(old('unit_id', $product->unit_id ?? '') == $u->id)>{{ $u->name }} ({{ $u->short_name }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Conversion Rate</label>
            <input type="number" step="0.0001" min="0.0001" name="conversion_rate" value="{{ old('conversion_rate', $product->conversion_rate ?? 1) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Price</label>
            <input type="number" step="0.01" min="0" name="price" value="{{ $currentPrice }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Available Qty</label>
            <input type="number" step="0.001" min="0" name="available_qty" value="{{ old('available_qty', $product->available_qty ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div class="flex items-center pt-6">
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="rounded border-gray-300" />
                Active
            </label>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium">Product Image</label>
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 p-4 text-center hover:border-brand-500 dark:border-gray-700">
                <span class="text-sm font-medium text-brand-500">Upload Image</span>
                <span class="mt-1 text-xs text-gray-400">PNG, JPG up to 2MB</span>
                <input type="file" name="image" accept="image/*" class="hidden" data-image-preview="#product-images-preview" />
            </label>
            <div id="product-images-preview" class="mt-3 flex flex-wrap gap-2"></div>
            @php
                $currentImage = $isEdit ? ($product->images->firstWhere('is_primary', true) ?? $product->images->first()) : null;
            @endphp
            @if ($currentImage)
                <div class="mt-3">
                    <img src="{{ asset('storage/' . $currentImage->image_path) }}" class="h-16 w-16 rounded-lg border object-cover" alt="{{ $product->name }}" />
                </div>
            @endif
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Description</label>
            <textarea name="description" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description', $product->description ?? '') }}</textarea>
        </div>
    </div>

    <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
        <a href="{{ route('company.products.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600">
            {{ $isEdit ? 'Update Product' : 'Create Product' }}
        </button>
    </div>
</div>
