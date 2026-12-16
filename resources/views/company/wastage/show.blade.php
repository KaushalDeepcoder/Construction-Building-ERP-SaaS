@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Wastage #{{ $wastage->id }}</h1>
            <p class="text-sm text-gray-500">Date: {{ $wastage->wastage_date?->format('d/m/Y') }}</p>
        </div>
        <a href="{{ route('company.wastage.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Product</span><p class="font-medium">{{ $wastage->product?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Site</span><p class="font-medium">{{ $wastage->site?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Quantity</span><p class="font-medium">{{ $wastage->quantity }} {{ $wastage->product?->unit?->short_name }}</p></div>
        <div><span class="text-xs text-gray-500">Estimated Cost</span><p class="font-medium">{{ \App\Support\Money::format($wastage->estimated_cost, $defaultCurrencyCode) }}</p></div>
        <div class="sm:col-span-2"><span class="text-xs text-gray-500">Reason</span><p class="text-sm">{{ $wastage->reason ?: '-' }}</p></div>
    </div>
</div>
@endsection
