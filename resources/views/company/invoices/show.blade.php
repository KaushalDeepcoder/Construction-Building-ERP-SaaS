@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Invoice #{{ $invoice->number }}</h1>
            <p class="text-sm text-gray-500">Date: {{ optional($invoice->invoice_date)->format('d/m/Y') }} &bull; Status: {{ ucfirst($invoice->status) }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($invoice->status !== 'confirmed')
                <form method="POST" action="{{ route('company.invoices.confirm', $invoice) }}" class="inline">
                    @csrf
                    <button class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700">Confirm Invoice</button>
                </form>
                <a href="{{ route('company.invoices.edit', $invoice) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            @endif
            <a href="{{ route('company.invoices.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Customer</span><p class="font-medium">{{ $invoice->customer?->name ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Order #</span><p class="font-medium">{{ $invoice->order?->order_number ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Grand Total</span><p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($invoice->grand_total, $defaultCurrencyCode) }}</p></div>
        @if ($invoice->notes)
            <div class="sm:col-span-3"><span class="text-xs text-gray-500">Notes</span><p class="text-sm">{{ $invoice->notes }}</p></div>
        @endif
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3">Qty</th>
                    <th class="px-5 py-3">Unit Price</th>
                    <th class="px-5 py-3">Discount</th>
                    <th class="px-5 py-3">VAT</th>
                    <th class="px-5 py-3 text-right">Line Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $item->description }}</td>
                        <td class="px-5 py-3">{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($item->unit_price, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($item->discount, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($item->vat_amount, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-right font-medium">{{ \App\Support\Money::format($item->line_total, $defaultCurrencyCode) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
