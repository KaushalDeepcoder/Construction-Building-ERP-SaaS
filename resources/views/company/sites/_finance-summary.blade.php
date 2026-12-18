{{-- Expects: $summary (SiteFinanceService::overview row), $currencyCode --}}
<div class="space-y-4">
    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs uppercase text-gray-500">Budget used</p>
                <p class="text-2xl font-bold tabular-nums {{ $summary['remaining'] < 0 ? 'text-error-600' : 'text-gray-900 dark:text-white' }}">
                    {{ number_format($summary['spent'], 2) }}
                    <span class="text-sm font-normal text-gray-500">of {{ number_format($summary['budget'], 2) }} {{ $currencyCode }}</span>
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase text-gray-500">{{ $summary['remaining'] < 0 ? 'Over budget' : 'Remaining' }}</p>
                <p class="text-lg font-semibold tabular-nums {{ $summary['remaining'] < 0 ? 'text-error-600' : 'text-success-600' }}">{{ number_format(abs($summary['remaining']), 2) }}</p>
            </div>
        </div>
        <x-budget-meter class="mt-3" :used="$summary['spent']" :total="$summary['budget']" />
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div><dt class="text-xs text-gray-500">Purchases</dt><dd class="font-medium tabular-nums">{{ number_format($summary['purchases'], 2) }}</dd></div>
            <div><dt class="text-xs text-gray-500">Store orders</dt><dd class="font-medium tabular-nums">{{ number_format($summary['direct_orders'], 2) }}</dd></div>
            <div><dt class="text-xs text-gray-500">Expenses</dt><dd class="font-medium tabular-nums">{{ number_format($summary['expenses'], 2) }}</dd></div>
            <div><dt class="text-xs text-gray-500">Allocated to cost heads</dt><dd class="font-medium tabular-nums">{{ number_format($summary['allocated'], 2) }}</dd></div>
        </dl>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold">Customers</p>
            <dl class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Billed</dt><dd class="tabular-nums">{{ number_format($summary['billed'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Received</dt><dd class="tabular-nums text-success-600">{{ number_format($summary['received'], 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-1 font-semibold dark:border-gray-800"><dt>Receivable</dt><dd class="tabular-nums">{{ number_format($summary['receivable'], 2) }}</dd></div>
            </dl>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold">Suppliers</p>
            <dl class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Purchased</dt><dd class="tabular-nums">{{ number_format($summary['supplier_billed'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Paid</dt><dd class="tabular-nums text-success-600">{{ number_format($summary['supplier_paid'], 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-1 font-semibold dark:border-gray-800"><dt>Payable</dt><dd class="tabular-nums">{{ number_format($summary['payable'], 2) }}</dd></div>
            </dl>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold">Cash in hand</p>
            <dl class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Given</dt><dd class="tabular-nums">{{ number_format($summary['cash_given'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Spent</dt><dd class="tabular-nums text-error-600">{{ number_format($summary['cash_spent'], 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-1 font-semibold dark:border-gray-800"><dt>Held now</dt><dd class="tabular-nums">{{ number_format($summary['cash_held'], 2) }}</dd></div>
            </dl>
        </div>
    </div>
</div>
