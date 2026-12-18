@extends('layouts.app')

@section('content')
@php
    $activeFilters = collect(['site_id', 'product_id', 'category_id', 'unit_type', 'from_date', 'to_date', 'location', 'stock_status', 'product_type'])
        ->filter(fn ($k) => filled($filters[$k] ?? null))
        ->count();
@endphp
<div class="inventory-report space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Reports</p>
            <h1 class="mt-0.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">Results are scoped to your active company and assigned sites.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                href="{{ route('company.reports.inventory-export', ['report' => $report, 'format' => 'excel'] + request()->query()) }}">
                <svg class="h-4 w-4 text-success-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Export CSV</span>
            </a>
            <a class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-2xs transition hover:bg-brand-600"
                target="_blank" rel="noopener"
                href="{{ route('company.reports.inventory-export', ['report' => $report, 'format' => 'pdf'] + request()->query()) }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Print / PDF</span>
            </a>
        </div>
    </div>

    <x-erp.filter-toolbar :action="route('company.reports.inventory', ['report' => $report])" searchPlaceholder="Search product or SKU..." :resetUrl="route('company.reports.inventory', ['report' => $report])" :hasAdvanced="true" :activeCount="$activeFilters">
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Permitted Sites</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected(($filters['site_id'] ?? '') == $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>

        <x-slot:advanced>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Product</label>
                <select name="product_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Products</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(($filters['product_id'] ?? '') == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Category</label>
                <select name="category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Unit</label>
                <select name="unit_type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Units</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->short_name ?: $unit->name }}" @selected(($filters['unit_type'] ?? '') === ($unit->short_name ?: $unit->name))>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Stock Status</label>
                <select name="stock_status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Any Stock Status</option>
                    <option value="in-stock" @selected(($filters['stock_status'] ?? '') === 'in-stock')>In Stock</option>
                    <option value="low" @selected(($filters['stock_status'] ?? '') === 'low')>Low Stock</option>
                    <option value="out" @selected(($filters['stock_status'] ?? '') === 'out')>Out of Stock</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">From Date</label>
                <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">To Date</label>
                <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Location</label>
                <select name="location" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Locations</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location }}" @selected(($filters['location'] ?? '') === $location)>{{ str($location)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Product Type</label>
                <select name="product_type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Product Types</option>
                    <option value="0" @selected((string) ($filters['product_type'] ?? '') === '0')>Material</option>
                    <option value="1" @selected((string) ($filters['product_type'] ?? '') === '1')>Product</option>
                    <option value="2" @selected((string) ($filters['product_type'] ?? '') === '2')>Material &amp; Product</option>
                </select>
            </div>
        </x-slot:advanced>
    </x-erp.filter-toolbar>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500">Total Rows</span>
            <strong class="mt-1 block text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($rows->count()) }}</strong>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500">Available Quantity</span>
            <strong class="mt-1 block text-2xl font-bold text-brand-600">{{ number_format((float) $rows->sum('available'), 3) }}</strong>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500">Wastage</span>
            <strong class="mt-1 block text-2xl font-bold text-warning-600">{{ number_format((float) $rows->sum('wastage'), 3) }}</strong>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500">Returns</span>
            <strong class="mt-1 block text-2xl font-bold text-success-600">{{ number_format((float) $rows->sum('returns'), 3) }}</strong>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    @if ($rows->isNotEmpty())
                        @foreach (array_keys((array) $rows->first()) as $column)
                            <th class="whitespace-nowrap px-4 py-3">{{ str($column)->replace('_', ' ')->title() }}</th>
                        @endforeach
                    @else
                        <th class="px-4 py-3">Report Data</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($rows as $row)
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        @foreach ((array) $row as $value)
                            <td class="whitespace-nowrap px-4 py-3">{{ is_numeric($value) ? number_format((float) $value, 3) : ($value ?? '—') }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td class="px-5 py-10 text-center text-gray-500" colspan="20">No report records match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
