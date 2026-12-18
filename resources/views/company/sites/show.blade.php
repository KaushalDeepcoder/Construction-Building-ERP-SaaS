@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $site->name }}</h1>
            <p class="text-sm text-gray-500">Code: {{ $site->code }} &bull; Status: {{ ucfirst(str_replace('_', ' ', $site->status)) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
                ['site_budgets.view', route('company.site-budgets.index', ['site_id' => $site->id]), 'Budgets'],
                ['accounts.view', route('company.cash-in-hand.statement', ['site_id' => $site->id]), 'Cash statement'],
                ['reports.view', route('company.reports.profit-loss.show', $site), 'P&L'],
            ] as [$permission, $url, $label])
                @if (auth()->user()?->hasPermission($permission))
                    <a href="{{ $url }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">{{ $label }}</a>
                @endif
            @endforeach
            <a href="{{ route('company.sites.edit', $site) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit Site</a>
            <a href="{{ route('company.sites.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @include('company.sites._finance-summary', ['summary' => $summary, 'currencyCode' => $currencyCode])

            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                    <h2 class="text-base font-semibold">Cost heads</h2>
                    @if (auth()->user()?->hasPermission('site_budgets.create'))
                        <a href="{{ route('company.site-budgets.index', ['site_id' => $site->id]) }}" class="text-xs font-medium text-brand-600 hover:underline">+ Allocate</a>
                    @endif
                </div>
                @include('company.site_budgets._heads-table', ['rows' => $costHeads, 'canEdit' => $canEditBudgets, 'canDelete' => $canDeleteBudgets])
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-4 text-base font-semibold">Site Details</h2>
                <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><span class="text-xs text-gray-500">Location</span><p class="font-medium">{{ $site->location ?: '-' }}</p></div>
                    <div><span class="text-xs text-gray-500">Type</span><p class="font-medium capitalize">{{ $site->type ?: '-' }}</p></div>
                    <div><span class="text-xs text-gray-500">Work Type</span><p class="font-medium">{{ $site->work_type ?: '-' }}</p></div>
                    <div><span class="text-xs text-gray-500">Start Date</span><p class="font-medium">{{ $site->start_date?->format('Y-m-d') ?? '-' }}</p></div>
                    <div><span class="text-xs text-gray-500">End Date</span><p class="font-medium">{{ $site->expected_end_date?->format('Y-m-d') ?? '-' }}</p></div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-2 text-base font-semibold">Estimated Budget</h2>
                <p class="text-2xl font-bold text-brand-600">{{ $site->formattedBudget() }}</p>
                @if (strtoupper((string) $site->budget_currency_code) !== strtoupper($currencyCode))
                    <p class="mt-1 text-xs text-gray-500">
                        = {{ number_format($site->budgetBaseAmount(), 2) }} {{ $currencyCode }}
                        at {{ rtrim(rtrim(number_format((float) $site->budget_exchange_rate, 6), '0'), '.') }}
                    </p>
                @else
                    <p class="mt-1 text-xs text-gray-500">Currency: {{ $currencyCode }}</p>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-3 text-base font-semibold">Assigned Customers ({{ $site->customers->count() }})</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($site->customers as $customer)
                        <li class="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2 dark:border-gray-800">
                            <a href="{{ route('company.customers.show', $customer) }}" class="font-medium text-brand-600 hover:underline">{{ $customer->name }}</a>
                            <span class="text-xs text-gray-400">{{ $customer->code }}</span>
                        </li>
                    @empty
                        <li class="text-xs text-gray-500">No customers assigned.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-3 text-base font-semibold">Assigned Supervisors ({{ $site->managers->count() }})</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($site->managers as $supervisor)
                        <li class="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2 dark:border-gray-800">
                            <span class="font-medium">{{ $supervisor->name }}</span>
                            <span class="text-xs text-gray-400">{{ $supervisor->email }}</span>
                        </li>
                    @empty
                        <li class="text-xs text-gray-500">No supervisors assigned.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
