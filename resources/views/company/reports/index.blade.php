@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">ERP Financial &amp; Site Reports</h1>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs text-gray-500">Net Sales</p><h2 class="mt-1 text-xl font-bold">{{ number_format($netSales, 2) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs text-gray-500">Net Purchases</p><h2 class="mt-1 text-xl font-bold">{{ number_format($netPurchases, 2) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs text-gray-500">Expenses</p><h2 class="mt-1 text-xl font-bold">{{ number_format($totalExpenses, 2) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs text-gray-500">Wastage</p><h2 class="mt-1 text-xl font-bold">{{ number_format($totalWastage, 2) }}</h2></div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]"><p class="text-xs text-gray-500">Net Profit / Loss</p><h2 class="mt-1 text-xl font-bold">{{ number_format($netProfit, 2) }}</h2></div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold">Site-Wise Summary</h3>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="py-2">Site</th><th class="py-2">Sales</th><th class="py-2">Purchases</th><th class="py-2">Expenses</th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($siteSummary as $row)
                        <tr><td class="py-2 font-medium">{{ $row['site']->name }}</td><td class="py-2">{{ number_format($row['sales'], 2) }}</td><td class="py-2">{{ number_format($row['purchases'], 2) }}</td><td class="py-2">{{ number_format($row['expenses'], 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold">Customer-Wise Summary</h3>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="py-2">Customer</th><th class="py-2">Sales</th><th class="py-2">Paid</th><th class="py-2">Balance</th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($customerSummary as $row)
                        <tr><td class="py-2 font-medium">{{ $row['customer']->name }}</td><td class="py-2">{{ number_format($row['sales'], 2) }}</td><td class="py-2">{{ number_format($row['payments'], 2) }}</td><td class="py-2">{{ number_format((float) $row['customer']->current_balance, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 font-semibold">Site-Wise Product Procurement</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="py-2">Site</th><th class="py-2">Product</th><th class="py-2">Qty</th><th class="py-2">Total Cost</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($siteProductSummary as $row)
                    <tr><td class="py-2 font-medium">{{ $row->site_name }}</td><td class="py-2">{{ $row->product_name }}</td><td class="py-2">{{ $row->total_qty }}</td><td class="py-2">{{ number_format((float) $row->total_cost, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
