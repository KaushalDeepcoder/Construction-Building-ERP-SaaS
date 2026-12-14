@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Inventory Stock</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.inventory.adjust') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <select name="warehouse_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
        <select name="product_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>@endforeach</select>
        <input type="number" step="0.001" name="quantity" required placeholder="Qty" class="h-10 w-32 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Set Stock</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Warehouse</th><th class="px-5 py-3">Product</th><th class="px-5 py-3">Quantity</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($stocks as $st)
                    <tr><td class="px-5 py-3">{{ $st->warehouse?->name }}</td><td class="px-5 py-3 font-medium">{{ $st->product?->name }}</td><td class="px-5 py-3">{{ $st->quantity }} {{ $st->product?->unit?->short_name }}</td></tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-6 text-center text-gray-500">No stock records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
