@extends('layouts.app')

@section('content')
@php
    $totals = $report['totals'];
    $row = $siteRow ?? [
        'site_name' => $siteLabel,
        'budget' => $totals['budget'],
        'purchases' => $totals['purchases'],
        'direct_orders' => $totals['direct_orders'],
        'expenses' => $totals['expenses'],
        'profit_loss' => $totals['profit_loss'],
    ];
    $plPositive = $row['profit_loss'] >= 0;
    $plLabel = $plPositive ? 'Profit' : 'Loss';
    $listQuery = array_filter([
        'year' => $filters['year'] ?? null,
        'from' => $filters['from'] ?? null,
        'to' => $filters['to'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');
    $exportQuery = $listQuery + ['site_id' => $site->id];
    $activeFilters = collect(['from', 'to', 'year'])->filter(fn ($k) => filled($filters[$k] ?? null))->count();
@endphp
<div class="profit-loss-report space-y-6" data-profit-loss-report>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Reports · Profit &amp; Loss</p>
            <h1 class="mt-0.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $site->name }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">
                {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}
                · Site details
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 profit-loss-actions">
            <a href="{{ route('company.reports.profit-loss', $listQuery) }}"
               class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                &larr; All sites
            </a>
            <a class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
               href="{{ route('company.reports.profit-loss-export', ['format' => 'excel'] + $exportQuery) }}">
                <span>Export CSV</span>
            </a>
            <a class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-2xs transition hover:bg-brand-600"
               target="_blank" rel="noopener"
               href="{{ route('company.reports.profit-loss-export', ['format' => 'pdf'] + $exportQuery) }}">
                <span>Print / PDF</span>
            </a>
        </div>
    </div>

    <x-erp.filter-toolbar
        :action="route('company.reports.profit-loss.show', $site)"
        searchPlaceholder="Filter period above…"
        :resetUrl="route('company.reports.profit-loss.show', $site)"
        :hasAdvanced="true"
        :activeCount="$activeFilters"
    >
        <select name="year" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900" data-pl-year>
            @for ($y = (int) now()->format('Y') + 1; $y >= (int) now()->format('Y') - 5; $y--)
                <option value="{{ $y }}" @selected((int) $year === $y)>{{ $y }}</option>
            @endfor
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" title="From" />
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" title="To" />

        <x-slot:advanced>
            <p class="text-xs text-gray-500 sm:col-span-2">
                Changing the year resets the period to 1 Jan – 31 Dec of that year when you apply filters.
            </p>
        </x-slot:advanced>
    </x-erp.filter-toolbar>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500">Site Budget ({{ $currencyCode }})</p>
            <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ \App\Support\Money::format($row['budget'], $currencyCode) }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500">Purchases (incl. VAT)</p>
            <p class="mt-1 text-xl font-bold text-error-600">{{ \App\Support\Money::format($row['purchases'], $currencyCode) }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500">Direct Store Orders</p>
            <p class="mt-1 text-xl font-bold text-error-600">{{ \App\Support\Money::format($row['direct_orders'], $currencyCode) }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500">Expenses</p>
            <p class="mt-1 text-xl font-bold text-error-600">{{ \App\Support\Money::format($row['expenses'], $currencyCode) }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs font-medium text-gray-500">{{ $plLabel }} ({{ $currencyCode }})</p>
            <p @class(['mt-1 text-xl font-bold', 'text-success-600' => $plPositive, 'text-error-600' => ! $plPositive])>
                {{ \App\Support\Money::format(abs($row['profit_loss']), $currencyCode) }}
            </p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="border-b border-gray-100 px-5 py-3 text-sm font-semibold dark:border-gray-800">Summary</div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Site</th>
                    <th class="px-5 py-3 text-right">Budget ({{ $currencyCode }})</th>
                    <th class="px-5 py-3 text-right">Purchases</th>
                    <th class="px-5 py-3 text-right">Direct Store Orders</th>
                    <th class="px-5 py-3 text-right">Expenses</th>
                    <th class="px-5 py-3 text-right">Profit / Loss</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="px-5 py-3 font-medium">{{ $row['site_name'] }}</td>
                    <td class="px-5 py-3 text-right tabular-nums">{{ number_format($row['budget'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['purchases'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['direct_orders'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['expenses'], 2) }}</td>
                    <td @class(['px-5 py-3 text-right font-semibold tabular-nums', 'text-success-600' => $plPositive, 'text-error-600' => ! $plPositive])>
                        {{ $plPositive ? '' : '-' }}{{ number_format(abs($row['profit_loss']), 2) }}
                    </td>
                </tr>
            </tbody>
            <tfoot class="border-t border-gray-200 bg-gray-50 font-semibold dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <td class="px-5 py-3">Total</td>
                    <td class="px-5 py-3 text-right tabular-nums">{{ number_format($row['budget'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['purchases'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['direct_orders'], 2) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-error-600">{{ number_format($row['expenses'], 2) }}</td>
                    <td @class(['px-5 py-3 text-right tabular-nums', 'text-success-600' => $plPositive, 'text-error-600' => ! $plPositive])>
                        {{ $plPositive ? '' : '-' }}{{ number_format(abs($row['profit_loss']), 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="space-y-6">
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-100 px-5 py-3 text-sm font-semibold dark:border-gray-800">Purchases (incl. VAT)</div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-3">Purchase #</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Converted Order</th>
                        <th class="px-5 py-3 text-right">Amount ({{ $currencyCode }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($report['details']['purchases'] as $p)
                        <tr>
                            <td class="px-5 py-3 font-medium">
                                <a href="{{ route('company.purchases.show', $p['id']) }}" class="text-brand-600 hover:underline">{{ $p['number'] }}</a>
                            </td>
                            <td class="px-5 py-3">{{ $p['date'] }}</td>
                            <td class="px-5 py-3">
                                @if ($p['order_id'])
                                    <a href="{{ route('company.orders.show', $p['order_id']) }}" class="rounded bg-brand-50 px-2 py-0.5 text-xs text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">Order #{{ $p['order_id'] }}</a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums font-medium">{{ number_format($p['amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No purchases in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-100 px-5 py-3 text-sm font-semibold dark:border-gray-800">Direct Store Orders (excluding purchase-converted orders)</div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-3">Order #</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Amount ({{ $currencyCode }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($report['details']['direct_orders'] as $o)
                        <tr>
                            <td class="px-5 py-3 font-medium">
                                <a href="{{ route('company.orders.show', $o['id']) }}" class="text-brand-600 hover:underline">{{ $o['number'] ?? ('Order #'.$o['id']) }}</a>
                            </td>
                            <td class="px-5 py-3">{{ $o['date'] }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $o['status'] }}</span>
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums font-medium">{{ number_format($o['amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No direct store orders in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-100 px-5 py-3 text-sm font-semibold dark:border-gray-800">Site Expenses</div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3 text-right">Amount ({{ $currencyCode }})</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($report['details']['expenses'] as $e)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $e['number'] }}</td>
                            <td class="px-5 py-3">{{ $e['date'] }}</td>
                            <td class="px-5 py-3">{{ $e['category'] }}</td>
                            <td class="px-5 py-3 text-right tabular-nums font-medium">{{ number_format($e['amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No site expenses in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-xs text-gray-500">
        Profit / Loss = Site Budget − Purchases (incl. VAT &amp; other charges) − Direct Store Orders (excluding orders auto-converted from Purchases) − Site Expenses. All amounts in {{ $currencyCode }}, converted at each document's own exchange rate.
    </p>
</div>
@endsection
