@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Expenses</h1>
            <p class="text-sm text-gray-500">Record site and general expenses in multiple currencies (automatically converted to {{ $defaultCurrencyCode }} for budgets and accounts).</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('company.expense-categories.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Expense Categories</a>
            <a href="{{ route('company.expenses.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Expense</a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.expenses.index')" searchPlaceholder="Search title, category, ref, notes..." :resetUrl="route('company.expenses.index')">
        <select name="expense_category_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Categories</option>
            @foreach ($expenseCategories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('expense_category_id') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Sites</option>
            @foreach ($sites as $s)
                <option value="{{ $s->id }}" @selected((string) request('site_id') === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <select name="currency" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Currencies</option>
            @foreach ($enabledCurrencies as $cc)
                @php $code = $cc->currency?->code; @endphp
                @if ($code)
                    <option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>
                @endif
            @endforeach
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Title</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Site</th>
                    <th class="px-5 py-3">Method / Account</th>
                    <th class="px-5 py-3">Currency</th>
                    <th class="px-5 py-3">Amount</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($expenses as $e)
                    @php
                        $eCurrency = strtoupper((string) ($e->currency ?: $defaultCurrencyCode));
                        $isForeign = $eCurrency !== strtoupper($defaultCurrencyCode);
                        $baseAmount = (float) ($e->default_amount ?: $e->toDefaultAmount((float) $e->amount));
                    @endphp
                    <tr>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($e->expense_date) }}</td>
                        <td class="px-5 py-3 font-medium">
                            {{ $e->title }}
                            @if ($e->reference)
                                <div class="text-[11px] text-gray-400">Ref: {{ $e->reference }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3">{{ $e->expenseCategory?->name ?? $e->category }}</td>
                        <td class="px-5 py-3">{{ $e->site?->name ?? 'General' }}</td>
                        <td class="px-5 py-3 text-xs">
                            <span class="capitalize">{{ str_replace('_', ' ', $e->payment_method ?? 'cash') }}</span>
                            @if ($e->bankAccount)
                                <div class="text-[11px] text-gray-400">{{ $e->bankAccount->bank_name }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-xs font-medium">{{ $eCurrency }}</td>
                        <td class="px-5 py-3 font-medium">
                            {{ \App\Support\Money::format($e->amount, $eCurrency) }}
                            @if ($isForeign)
                                <div class="text-[11px] text-gray-400">≈ {{ \App\Support\Money::format($baseAmount, $defaultCurrencyCode) }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :editUrl="route('company.expenses.edit', $e)"
                                :deleteUrl="route('company.expenses.destroy', $e)"
                                :deleteConfirm="'Delete expense ' . $e->title . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-6 text-center text-gray-500">No expenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $expenses->links() }}</div>
</div>
@endsection
