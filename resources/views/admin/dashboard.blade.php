@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Super Admin Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Real-time SaaS platform overview across all construction companies.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.tenants.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ New Company</a>
            <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">+ New Plan</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Companies</p>
            <h2 class="mt-2 text-3xl font-bold text-gray-800 dark:text-white">{{ $stats['total_tenants'] }}</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['active_tenants'] }} active</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Active / Trial Subscriptions</p>
            <h2 class="mt-2 text-3xl font-bold text-gray-800 dark:text-white">{{ $stats['active_subscriptions'] }}</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['active_plans'] }} active plans</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Approved Revenue</p>
            <h2 class="mt-2 text-3xl font-bold text-gray-800 dark:text-white">${{ number_format($stats['total_revenue'], 2) }}</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['pending_payments'] }} pending payments</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Open Support Tickets</p>
            <h2 class="mt-2 text-3xl font-bold text-gray-800 dark:text-white">{{ $stats['open_tickets'] }}</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['unpaid_invoices'] }} unpaid invoices</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">Recent Companies</h3>
                <a href="{{ route('admin.tenants.index') }}" class="text-xs font-medium text-brand-500 hover:underline">View all</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($recentTenants as $tenant)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <a href="{{ route('admin.tenants.show', $tenant) }}" class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $tenant->name }}</a>
                            <p class="text-xs text-gray-500">{{ $tenant->code }} &bull; {{ $tenant->email }}</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium capitalize text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $tenant->status }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-gray-500">No companies registered yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">Recent Payments</h3>
                <a href="{{ route('admin.payments.index') }}" class="text-xs font-medium text-brand-500 hover:underline">View all</a>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($recentPayments as $payment)
                    <div class="flex items-center justify-between py-3">
                        <div>
                            <a href="{{ route('admin.payments.show', $payment) }}" class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $payment->payment_reference }}</a>
                            <p class="text-xs text-gray-500">{{ $payment->tenant?->name }} &bull; {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium capitalize text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $payment->status }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-gray-500">No payments recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
