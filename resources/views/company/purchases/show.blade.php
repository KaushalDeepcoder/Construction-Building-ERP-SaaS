@extends('layouts.app')

@section('content')
@php
    $pCurrency = strtoupper((string) ($purchase->currency ?: $defaultCurrencyCode));
    $isForeign = $pCurrency !== strtoupper($defaultCurrencyCode);
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Purchase #{{ $purchase->reference_no }}</h1>
            <p class="text-sm text-gray-500">
                Date: {{ $purchase->purchase_date?->format('d/m/Y') }} &bull; Currency: {{ $pCurrency }}
                @if ($isForeign) (Rate: {{ number_format((float) $purchase->exchange_rate, 6) }} {{ $defaultCurrencyCode }}) @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if ($purchase->generatedOrder)
                <a href="{{ route('company.orders.show', $purchase->generatedOrder) }}" class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700">
                    View Converted Order #{{ $purchase->generatedOrder->order_number }}
                </a>
            @endif
            <a href="{{ route('company.purchases.edit', $purchase) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            <a href="{{ route('company.purchases.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Supplier</span><p class="font-medium">{{ $purchase->supplier?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Site</span><p class="font-medium">{{ $purchase->site?->name ?? 'None (Stock Only)' }}</p></div>
        <div><span class="text-xs text-gray-500">Invoice No</span><p class="font-medium">{{ $purchase->reference_no }}</p></div>
        <div><span class="text-xs text-gray-500">Subtotal</span><p class="font-medium">{{ \App\Support\Money::format($purchase->subtotal, $pCurrency) }}</p></div>
        <div><span class="text-xs text-gray-500">Other Charges + VAT ({{ number_format((float) $purchase->vat_percent, 2) }}%)</span><p class="font-medium">{{ \App\Support\Money::format((float) $purchase->other_charges + (float) $purchase->tax_amount, $pCurrency) }}</p></div>
        <div>
            <span class="text-xs text-gray-500">Grand Total</span>
            <p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($purchase->total_amount, $pCurrency) }}</p>
            @if ($isForeign)
                <p class="text-xs text-gray-500">≈ {{ \App\Support\Money::format($purchase->toDefaultAmount((float) $purchase->total_amount), $defaultCurrencyCode) }}</p>
            @endif
        </div>
        @if ($purchase->notes)
            <div class="sm:col-span-3"><span class="text-xs text-gray-500">Notes</span><p class="text-sm">{{ $purchase->notes }}</p></div>
        @endif
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Quantity</th>
                    <th class="px-5 py-3">Unit Price</th>
                    <th class="px-5 py-3 text-right">Line Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($purchase->items as $item)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $item->product?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $item->quantity }} {{ $item->product?->unit?->short_name }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($item->unit_price, $pCurrency) }}</td>
                        <td class="px-5 py-3 text-right font-medium">{{ \App\Support\Money::format($item->line_total, $pCurrency) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
