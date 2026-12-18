@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Reports Overview</h1>
            <p class="text-sm text-gray-500">Financial &amp; site summary in {{ $baseCurrencyCode }} base currency.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('company.reports.profit-loss') }}" class="inline-flex h-10 items-center rounded-lg border border-brand-500 px-4 text-sm font-medium text-brand-600 shadow-2xs transition hover:bg-brand-50">Profit &amp; Loss</a>
            <a href="{{ route('company.reports.inventory', ['report' => 'site-stock']) }}" class="inline-flex h-10 items-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-2xs transition hover:bg-brand-600">View Site Stock Report</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs font-medium text-gray-500">Net Sales</p><h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ \App\Support\Money::format($netSales, $baseCurrencyCode) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs font-medium text-gray-500">Net Purchases</p><h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ \App\Support\Money::format($netPurchases, $baseCurrencyCode) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs font-medium text-gray-500">Expenses</p><h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ \App\Support\Money::format($totalExpenses, $baseCurrencyCode) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs font-medium text-gray-500">Wastage</p><h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ \App\Support\Money::format($totalWastage, $baseCurrencyCode) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs font-medium text-gray-500">Net Profit / Loss</p><h2 class="mt-1 text-xl font-bold {{ $netProfit >= 0 ? 'text-success-600' : 'text-error-600' }}">{{ \App\Support\Money::format($netProfit, $baseCurrencyCode) }}</h2></div>
    </div>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">All Reports</p>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Stock &amp; Operational Reports</h2>
            </div>
            <span class="text-xs text-gray-500">Company and site access controls applied</span>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('company.reports.profit-loss') }}" class="group rounded-xl border border-gray-200 p-4 transition hover:border-brand-300 hover:bg-brand-25 dark:border-gray-800 dark:hover:border-brand-500/40 dark:hover:bg-brand-500/5">
                <span class="text-sm font-semibold text-gray-900 group-hover:text-brand-700 dark:text-white">Profit &amp; Loss</span>
                <span class="mt-1.5 block text-xs text-gray-500">Site budget vs purchases, orders &amp; expenses &rarr;</span>
            </a>
            @foreach (\App\Services\Erp\InventoryReportService::REPORTS as $reportKey => $reportTitle)
                <a href="{{ route('company.reports.inventory', ['report' => $reportKey]) }}" class="group rounded-xl border border-gray-200 p-4 transition hover:border-brand-300 hover:bg-brand-25 dark:border-gray-800 dark:hover:border-brand-500/40 dark:hover:bg-brand-500/5">
                    <span class="text-sm font-semibold text-gray-900 group-hover:text-brand-700 dark:text-white">{{ $reportTitle }}</span>
                    <span class="mt-1.5 block text-xs text-gray-500">Open report &amp; filters &rarr;</span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Site-Wise Summary</h3>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr><th class="py-2">Site</th><th class="py-2">Sales</th><th class="py-2">Purchases</th><th class="py-2">Expenses</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($siteSummary as $row)
                        <tr>
                            <td class="py-2 font-medium">{{ $row['site']->name }}</td>
                            <td class="py-2">{{ \App\Support\Money::format($row['sales'], $baseCurrencyCode) }}</td>
                            <td class="py-2">{{ \App\Support\Money::format($row['purchases'], $baseCurrencyCode) }}</td>
                            <td class="py-2">{{ \App\Support\Money::format($row['expenses'], $baseCurrencyCode) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-500">No site data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Customer-Wise Summary</h3>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr><th class="py-2">Customer</th><th class="py-2">Sales</th><th class="py-2">Paid</th><th class="py-2">Balance</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($customerSummary as $row)
                        <tr>
                            <td class="py-2 font-medium">{{ $row['customer']->name }}</td>
                            <td class="py-2">{{ \App\Support\Money::format($row['sales'], $baseCurrencyCode) }}</td>
                            <td class="py-2">{{ \App\Support\Money::format($row['payments'], $baseCurrencyCode) }}</td>
                            <td class="py-2 font-medium">{{ \App\Support\Money::format($row['customer']->current_balance, $baseCurrencyCode) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-500">No customer data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 font-semibold text-gray-900 dark:text-white">Site-Wise Product Procurement</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr><th class="py-2">Site</th><th class="py-2">Product</th><th class="py-2">Qty</th><th class="py-2">Total Cost</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($siteProductSummary as $row)
                    <tr>
                        <td class="py-2 font-medium">{{ $row->site_name }}</td>
                        <td class="py-2">{{ $row->product_name }}</td>
                        <td class="py-2">{{ $row->total_qty }}</td>
                        <td class="py-2 font-medium">{{ \App\Support\Money::format($row->total_cost, $baseCurrencyCode) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-gray-500">No procurement data yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
