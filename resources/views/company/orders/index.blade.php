@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Orders</h1>
            <p class="text-sm text-gray-500">Manage site orders, converted purchase orders, approvals, and deliveries.</p>
        </div>
        <a href="{{ route('company.orders.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Order</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.orders.index')" searchPlaceholder="Search order #, site, purchase ref..." :resetUrl="route('company.orders.index')">
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Sites</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) request('site_id') === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Statuses</option>
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'outfordelivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'rejected' => 'Rejected'] as $val => $lbl)
                <option value="{{ $val }}" @selected(request('status') === $val)>{{ $lbl }}</option>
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
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Order #</th>
                    <th class="px-4 py-3 font-medium">Site</th>
                    <th class="px-4 py-3 font-medium">Source</th>
                    <th class="px-4 py-3 font-medium">Priority</th>
                    <th class="px-4 py-3 font-medium">Currency</th>
                    <th class="px-4 py-3 font-medium">Grand Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($orders as $order)
                    @php
                        $oCurrency = strtoupper((string) ($order->currency ?: $defaultCurrencyCode));
                        $isForeign = $oCurrency !== strtoupper($defaultCurrencyCode);
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('company.orders.show', $order) }}" class="text-brand-600 hover:underline">{{ $order->order_number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $order->site?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @if ($order->generatedPurchase)
                                <a href="{{ route('company.purchases.show', $order->generatedPurchase) }}" class="inline-flex rounded bg-brand-50 px-2 py-0.5 text-[11px] font-medium text-brand-700 hover:underline">
                                    Purchase #{{ $order->generatedPurchase->reference_no }}
                                </a>
                            @else
                                <span class="text-xs text-gray-400">Direct</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ ucfirst($order->priority) }}</td>
                        <td class="px-4 py-3 text-xs font-medium">{{ $oCurrency }}</td>
                        <td class="px-4 py-3 font-medium">
                            {{ \App\Support\Money::format($order->grand_total, $oCurrency) }}
                            @if ($isForeign)
                                <div class="text-[11px] text-gray-400">≈ {{ \App\Support\Money::format($order->toDefaultAmount((float) $order->grand_total), $defaultCurrencyCode) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3"><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium dark:bg-gray-800">{{ ucfirst($order->status) }}</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @php
                                $nextActionUrl = match ($order->status) {
                                    'pending' => route('company.orders.approve', $order),
                                    'approved' => route('company.orders.deliver', $order),
                                    'outfordelivery' => route('company.orders.complete', $order),
                                    default => null,
                                };
                                $nextActionTitle = match ($order->status) {
                                    'pending' => 'Approve Order',
                                    'approved' => 'Mark Out for Delivery',
                                    'outfordelivery' => 'Mark Delivered',
                                    default => '',
                                };
                                $isLocked = in_array($order->status, ['outfordelivery', 'delivered', 'completed'], true);
                            @endphp
                            <x-erp.action-buttons
                                :confirmUrl="$nextActionUrl"
                                :confirmTitle="$nextActionTitle"
                                :viewUrl="route('company.orders.show', $order)"
                                :editUrl="$isLocked ? null : route('company.orders.edit', $order)"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection
