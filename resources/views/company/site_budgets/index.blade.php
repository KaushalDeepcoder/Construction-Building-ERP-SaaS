@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $canCreate = $user?->hasPermission('site_budgets.create') ?? false;
    $canEdit = $user?->hasPermission('site_budgets.edit') ?? false;
    $canDelete = $user?->hasPermission('site_budgets.delete') ?? false;
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Site Budgets</h1>
            <p class="text-sm text-gray-500">Each site's total budget split into cost heads. Actuals come from received purchases, store orders and expenses. Amounts in {{ $currencyCode }}.</p>
        </div>
        <form method="GET" action="{{ route('company.site-budgets.index') }}">
            <select name="site_id" data-auto-submit class="h-10 w-56 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All sites</option>
                @foreach ($sites as $s)
                    <option value="{{ $s->id }}" @selected($selectedId === (int) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    @if ($canCreate && $sites->isNotEmpty())
        <form method="POST" action="{{ route('company.site-budgets.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-6 dark:border-gray-800 dark:bg-white/[0.03]" x-data="{ type: '{{ old('head_type', \App\Models\SiteBudget::HEAD_EXPENSE) }}' }">
            @csrf
            <select name="site_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm sm:col-span-2 dark:border-gray-700 dark:bg-gray-900">
                <option value="">Select site *</option>
                @foreach ($sites as $s)
                    <option value="{{ $s->id }}" @selected((int) old('site_id', $selectedId) === (int) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <select name="head_type" x-model="type" data-native-select class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($headTypes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <div x-show="type === '{{ \App\Models\SiteBudget::HEAD_EXPENSE }}'">
                <select name="expense_category_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Expense category *</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) old('expense_category_id') === (int) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="type === '{{ \App\Models\SiteBudget::HEAD_MATERIALS }}'" x-cloak>
                <input type="text" name="cost_head" value="{{ old('cost_head') }}" maxlength="150" placeholder="Label (default: Materials)" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <input type="number" step="0.01" min="0" name="allocated_amount" value="{{ old('allocated_amount') }}" required placeholder="Allocated ({{ $currencyCode }}) *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">+ Allocate</button>
        </form>
    @endif

    @forelse ($visibleSites as $site)
        @php $summary = $overview[$site->id]; @endphp
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <header class="flex flex-col gap-3 border-b border-gray-100 p-4 md:flex-row md:items-center md:justify-between dark:border-gray-800">
                <div>
                    <a href="{{ route('company.sites.show', $site) }}" class="text-base font-semibold text-gray-900 hover:text-brand-600 dark:text-white">{{ $site->name }}</a>
                    <p class="text-xs text-gray-500">
                        Budget {{ number_format($summary['budget'], 2) }}
                        &bull; Allocated {{ number_format($summary['allocated'], 2) }}
                        &bull; Unallocated {{ number_format($summary['unallocated'], 2) }}
                    </p>
                </div>
                <div class="w-full md:w-72">
                    <div class="mb-1 flex justify-between text-xs">
                        <span class="text-gray-500">Spent {{ number_format($summary['spent'], 2) }}</span>
                        <span class="{{ $summary['remaining'] < 0 ? 'font-semibold text-error-600' : 'text-gray-500' }}">
                            {{ $summary['remaining'] < 0 ? 'Over by '.number_format(abs($summary['remaining']), 2) : number_format($summary['remaining'], 2).' left' }}
                        </span>
                    </div>
                    <x-budget-meter :used="$summary['spent']" :total="$summary['budget']" />
                </div>
            </header>
            @include('company.site_budgets._heads-table', ['rows' => $heads[$site->id]])
        </section>
    @empty
        <div class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-gray-700">No sites available.</div>
    @endforelse
</div>
@endsection
