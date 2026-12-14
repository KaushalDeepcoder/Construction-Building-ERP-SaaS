@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Sales</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    @error('stock')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('company.sales.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="reference_no" required placeholder="Sale Ref *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="customer_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <select name="warehouse_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">No Site</option>@foreach ($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach</select>
        <select name="product_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <input type="number" step="0.001" name="quantity" required placeholder="Qty *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="number" step="0.01" name="unit_price" required placeholder="Unit Price *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="sale_date" value="{{ date('Y-m-d') }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white sm:col-span-4 sm:w-48">Record Sale</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Ref #</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Warehouse</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Total</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($sales as $s)
                    <tr><td class="px-5 py-3 font-medium">{{ $s->reference_no }}</td><td class="px-5 py-3">{{ $s->customer?->name }}</td><td class="px-5 py-3">{{ $s->warehouse?->name }}</td><td class="px-5 py-3">{{ $s->sale_date?->format('Y-m-d') }}</td><td class="px-5 py-3">{{ number_format((float) $s->total_amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No sales yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
