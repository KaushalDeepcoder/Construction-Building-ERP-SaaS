@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Platform SaaS Reports</h1>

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
                @forelse ($tenantsByStatus as $status => $count)
                    <li class="flex justify-between capitalize"><span>{{ $status }}</span><span class="font-medium">{{ $count }}</span></li>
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
</div>
@endsection
