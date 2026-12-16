@extends('layouts.app')

@section('content')
@php
    $oCurrency = strtoupper((string) ($order->currency ?: $defaultCurrencyCode));
    $isForeign = $oCurrency !== strtoupper($defaultCurrencyCode);
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Order #{{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500">
                Status: {{ ucfirst($order->status) }} &bull; Currency: {{ $oCurrency }}
                @if ($isForeign) (Rate: {{ number_format((float) $order->exchange_rate, 6) }} {{ $defaultCurrencyCode }}) @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($order->generatedPurchase)
                <a href="{{ route('company.purchases.show', $order->generatedPurchase) }}" class="rounded-lg bg-brand-50 px-3 py-2 text-xs font-medium text-brand-700 hover:underline">
                    Source Purchase #{{ $order->generatedPurchase->reference_no }}
                </a>
            @endif
            @if (! in_array($order->status, ['outfordelivery', 'delivered', 'completed'], true))
                <a href="{{ route('company.orders.edit', $order) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            @endif
            <a href="{{ route('company.orders.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Site</span><p class="font-medium">{{ $order->site?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Customer</span><p class="font-medium">{{ $order->customer?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Priority</span><p class="font-medium capitalize">{{ $order->priority }}</p></div>
        <div><span class="text-xs text-gray-500">Subtotal</span><p class="font-medium">{{ \App\Support\Money::format($order->subtotal, $oCurrency) }}</p></div>
        <div><span class="text-xs text-gray-500">Other Charges + VAT ({{ number_format((float) $order->vat_percent, 2) }}%)</span><p class="font-medium">{{ \App\Support\Money::format((float) $order->other_charges + (float) $order->total_vat, $oCurrency) }}</p></div>
        <div>
            <span class="text-xs text-gray-500">Grand Total</span>
            <p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($order->grand_total, $oCurrency) }}</p>
            @if ($isForeign)
                <p class="text-xs text-gray-500">≈ {{ \App\Support\Money::format($order->toDefaultAmount((float) $order->grand_total), $defaultCurrencyCode) }}</p>
            @endif
        </div>
        @if ($order->note)
            <div class="sm:col-span-3"><span class="text-xs text-gray-500">Note</span><p class="text-sm">{{ $order->note }}</p></div>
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
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $item->product?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $item->quantity }} {{ $item->product?->unit?->short_name }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($item->unit_price, $oCurrency) }}</td>
                        <td class="px-5 py-3 text-right font-medium">{{ \App\Support\Money::format($item->line_total, $oCurrency) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
