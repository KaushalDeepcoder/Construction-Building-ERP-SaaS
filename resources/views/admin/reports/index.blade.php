@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Platform SaaS Reports</h1>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white">Export CSV</a>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><label class="mb-1 block text-xs text-gray-500">From</label><input type="date" name="from" value="{{ $from ?? '' }}" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        <div><label class="mb-1 block text-xs text-gray-500">To</label><input type="date" name="to" value="{{ $to ?? '' }}" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        <div><label class="mb-1 block text-xs text-gray-500">Company Status</label><select name="status" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">All</option>@foreach (['active', 'pending', 'suspended', 'deactivated'] as $st)<option value="{{ $st }}" @selected(($status ?? '') === $st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
        <button type="submit" class="h-9 rounded-lg bg-gray-800 px-4 text-sm font-medium text-white dark:bg-brand-500">Apply</button>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Approved Revenue</p>
            <h2 class="mt-2 text-2xl font-bold">${{ number_format($revenueTotal, 2) }}</h2>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Pending Payment Approvals</p>
            <h2 class="mt-2 text-2xl font-bold">${{ number_format($pendingAmount, 2) }}</h2>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Unpaid Invoices</p>
            <h2 class="mt-2 text-2xl font-bold">${{ number_format($unpaidInvoicesTotal, 2) }}</h2>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold">Tenants by Status</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($tenantsByStatus as $st => $count)
                    <li class="flex justify-between capitalize"><span>{{ $st }}</span><span class="font-medium">{{ $count }}</span></li>
                @empty
                    <li class="text-gray-500">No tenant data yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 font-semibold">Subscriptions by Plan</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($subscriptionsByPlan as $row)
                    <li class="flex justify-between"><span>{{ $row->name }}</span><span class="font-medium">{{ $row->total }}</span></li>
                @empty
                    <li class="text-gray-500">No subscription data yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 font-semibold">Expiring / Expired Subscriptions (Next 30 Days)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="py-2">Company</th><th class="py-2">Plan</th><th class="py-2">Status</th><th class="py-2">Ends At</th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($expiringSubscriptions ?? [] as $sub)
                        <tr><td class="py-2">{{ $sub->tenant?->name }}</td><td class="py-2">{{ $sub->plan?->name }}</td><td class="py-2 capitalize">{{ $sub->status }}</td><td class="py-2">{{ $sub->ends_at?->format('Y-m-d') ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500">No expiring subscriptions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
