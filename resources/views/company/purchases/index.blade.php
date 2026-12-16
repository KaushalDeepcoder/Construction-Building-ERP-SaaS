@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Purchases</h1>
            <p class="text-sm text-gray-500">Record supplier purchases in multiple currencies. Purchases linked to a site automatically convert into an Order.</p>
        </div>
        <a href="{{ route('company.purchases.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Purchase</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.purchases.index')" searchPlaceholder="Search invoice #, supplier, site..." :resetUrl="route('company.purchases.index')">
        <select name="supplier_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Suppliers</option>
            @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) request('supplier_id') === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Sites</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) request('site_id') === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
        <select name="currency" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Currencies</option>
            @foreach ($enabledCurrencies as $cc)
                @php $code = $cc->currency?->code; @endphp
                @if ($code)
                    <option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>
                @endif
            @endforeach
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Invoice No</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Supplier</th>
                    <th class="px-5 py-3">Site / Order</th>
                    <th class="px-5 py-3">Currency</th>
                    <th class="px-5 py-3">Total</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($purchases as $p)
                    @php
                        $pCurrency = strtoupper((string) ($p->currency ?: $defaultCurrencyCode));
                        $isForeign = $pCurrency !== strtoupper($defaultCurrencyCode);
                    @endphp
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.purchases.show', $p) }}" class="text-brand-600 hover:underline">{{ $p->reference_no }}</a>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($p->purchase_date) }}</td>
                        <td class="px-5 py-3">{{ $p->supplier?->name ?? '-' }}</td>
                        <td class="px-5 py-3">
                            <div>{{ $p->site?->name ?? '-' }}</div>
                            @if ($p->generatedOrder)
                                <a href="{{ route('company.orders.show', $p->generatedOrder) }}" class="mt-0.5 inline-flex rounded bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700 hover:underline">
                                    Order #{{ $p->generatedOrder->order_number }}
                                </a>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs font-medium">
                            {{ $pCurrency }}
                            @if ($isForeign)
                                <div class="text-[11px] text-gray-400">Rate: {{ number_format((float) $p->exchange_rate, 4) }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 font-medium">
                            {{ \App\Support\Money::format($p->total_amount, $pCurrency) }}
                            @if ($isForeign)
                                <div class="text-[11px] text-gray-400">
                                    ≈ {{ \App\Support\Money::format($p->toDefaultAmount((float) $p->total_amount), $defaultCurrencyCode) }}
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :viewUrl="route('company.purchases.show', $p)"
                                :editUrl="route('company.purchases.edit', $p)"
                                :deleteUrl="route('company.purchases.destroy', $p)"
                                :deleteConfirm="'Delete purchase ' . $p->reference_no . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $purchases->links() }}</div>
</div>
@endsection
