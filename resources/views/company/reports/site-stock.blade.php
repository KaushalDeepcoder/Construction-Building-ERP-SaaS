@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Site Stock Report</h1><p class="mt-1 text-sm text-gray-500">Current balances recorded in the site stock ledger.</p></div>
    <form method="GET" action="{{ route('company.reports.site-stock') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">All sites</option>@foreach ($sites as $site)<option value="{{ $site->id }}" @selected(($filters['site_id'] ?? null) == $site->id)>{{ $site->name }}</option>@endforeach</select>
        <select name="product_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">All products</option>@foreach ($products as $product)<option value="{{ $product->id }}" @selected(($filters['product_id'] ?? null) == $product->id)>{{ $product->name }}</option>@endforeach</select>
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search product name or SKU" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Filter</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm"><thead class="border-b text-xs uppercase text-gray-500"><tr><th class="px-5 py-3">Site</th><th class="px-5 py-3">Product</th><th class="px-5 py-3">SKU</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Location</th><th class="px-5 py-3">Quantity</th><th class="px-5 py-3">Unit</th></tr></thead>
        <tbody class="divide-y">@forelse ($balances as $balance)<tr><td class="px-5 py-3">{{ $balance->site->name }}</td><td class="px-5 py-3">{{ $balance->product->name }}</td><td class="px-5 py-3">{{ $balance->product->sku }}</td><td class="px-5 py-3">{{ $balance->product->category?->name }}</td><td class="px-5 py-3">{{ $balance->location }}</td><td class="px-5 py-3">{{ $balance->quantity }}</td><td class="px-5 py-3">{{ $balance->product->unit?->short_name }}</td></tr>@empty<tr><td colspan="7" class="px-5 py-6 text-center text-gray-500">No matching site stock balances.</td></tr>@endforelse</tbody></table>
        <div class="p-5">{{ $balances->links() }}</div>
    </div>
</div>
@endsection
