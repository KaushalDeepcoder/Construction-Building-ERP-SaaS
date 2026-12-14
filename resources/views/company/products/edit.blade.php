@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <h1 class="text-2xl font-bold">Edit Product: {{ $product->name }}</h1>
    <form method="POST" action="{{ route('company.products.update', $product) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">SKU *</label><input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Name *</label><input type="text" name="name" value="{{ old('name', $product->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Category</label><select name="category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">None</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($product->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Unit</label><select name="unit_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">None</option>@foreach ($units as $u)<option value="{{ $u->id }}" @selected($product->unit_id === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Purchase Price *</label><input type="number" step="0.01" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Selling Price *</label><input type="number" step="0.01" name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Reorder Level *</label><input type="number" step="0.001" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($product->is_active) /> Active</label>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Save Product</button></div>
    </form>
</div>
@endsection
