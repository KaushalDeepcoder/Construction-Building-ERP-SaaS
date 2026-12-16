@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Add Wastage</h1>
        <a href="{{ route('company.wastage.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.wastage.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Site</label>
                <select name="site_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">No Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('site_id') === (string) $site->id)>{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Product <span class="text-error-500">*</span></label>
                <select name="product_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Product</option>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected((string) old('product_id', $products->count() === 1 ? $products->first()->id : '') === (string) $p->id)>{{ $p->sku }} - {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Quantity <span class="text-error-500">*</span></label>
                <input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity', 1) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Wastage Date <span class="text-error-500">*</span></label>
                <input type="date" name="wastage_date" value="{{ old('wastage_date', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Reason</label>
                <textarea name="reason" rows="2" placeholder="Reason for wastage..." class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('reason') }}</textarea>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ route('company.wastage.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Record Wastage</button>
        </div>
    </form>
</div>
@endsection
