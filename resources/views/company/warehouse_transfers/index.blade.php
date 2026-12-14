@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Warehouse Transfers</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    @error('stock')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    @error('to_warehouse_id')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('company.warehouse-transfers.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="reference_no" required placeholder="Transfer Ref *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="from_warehouse_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($warehouses as $w)<option value="{{ $w->id }}">From: {{ $w->name }}</option>@endforeach</select>
        <select name="to_warehouse_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($warehouses as $w)<option value="{{ $w->id }}">To: {{ $w->name }}</option>@endforeach</select>
        <select name="product_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <input type="number" step="0.001" name="quantity" required placeholder="Qty *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="transfer_date" value="{{ date('Y-m-d') }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white sm:col-span-3 sm:w-48">Transfer Stock</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Ref #</th><th class="px-5 py-3">From</th><th class="px-5 py-3">To</th><th class="px-5 py-3">Product</th><th class="px-5 py-3">Qty</th><th class="px-5 py-3">Date</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($transfers as $t)
                    <tr><td class="px-5 py-3 font-medium">{{ $t->reference_no }}</td><td class="px-5 py-3">{{ $t->fromWarehouse?->name }}</td><td class="px-5 py-3">{{ $t->toWarehouse?->name }}</td><td class="px-5 py-3">{{ $t->product?->name }}</td><td class="px-5 py-3">{{ $t->quantity }}</td><td class="px-5 py-3">{{ $t->transfer_date?->format('Y-m-d') }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No transfers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
