@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">{{ $tenant->name }} &mdash; ERP Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">Plan: {{ $subscription?->plan?->name ?? 'None' }} ({{ ucfirst(str_replace('_', ' ', $subscription?->status ?? 'inactive')) }})</p>
        </div>
        <a href="{{ route('company.sites.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ New Site</a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Total Sites</p>
            <h2 class="mt-2 text-3xl font-bold">{{ $stats['sites'] }}</h2>
            <p class="mt-1 text-xs text-gray-500">{{ $stats['active_sites'] }} active</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Customers &amp; Suppliers</p>
            <h2 class="mt-2 text-3xl font-bold">{{ $stats['customers'] }} / {{ $stats['suppliers'] }}</h2>
            <p class="mt-1 text-xs text-gray-500">Customers / Suppliers</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Products &amp; Warehouses</p>
            <h2 class="mt-2 text-3xl font-bold">{{ $stats['products'] }} / {{ $stats['warehouses'] }}</h2>
            <p class="mt-1 text-xs text-gray-500">{{ $stats['low_stock_items'] }} low stock alerts</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500">Company Users</p>
            <h2 class="mt-2 text-3xl font-bold">{{ $stats['users'] }}</h2>
            <p class="mt-1 text-xs text-gray-500">Active workspace members</p>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 text-base font-semibold">Recent Construction Sites</h3>
        <div class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
            @forelse ($recentSites as $site)
                <div class="flex justify-between py-2.5">
                    <span><strong>{{ $site->code }}</strong> &mdash; {{ $site->name }}</span>
                    <span class="capitalize text-gray-500">{{ str_replace('_', ' ', $site->status) }}</span>
                </div>
            @empty
                <p class="py-3 text-gray-500">No sites created yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
