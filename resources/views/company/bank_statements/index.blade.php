@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Bank Statements</h1>
            <p class="text-sm text-gray-500">Generate, review, and confirm periodic bank account statements.</p>
        </div>
        <a href="{{ route('company.bank-statements.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ New Bank Statement</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('company.bank-statements.index') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div>
            <select name="bank_account_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Bank Accounts</option>
                @foreach ($bankAccounts as $ba)
                    <option value="{{ $ba->id }}" @selected((string) request('bank_account_id') === (string) $ba->id)>{{ $ba->bank_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Statuses</option>
                <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Filter</button>
            <a href="{{ route('company.bank-statements.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Statement #</th>
                    <th class="px-5 py-3">Bank Account</th>
                    <th class="px-5 py-3">Period</th>
                    <th class="px-5 py-3">Opening</th>
                    <th class="px-5 py-3">Credit</th>
                    <th class="px-5 py-3">Debit</th>
                    <th class="px-5 py-3">Closing</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($statements as $st)
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.bank-statements.show', $st) }}" class="text-brand-600 hover:underline">{{ $st->statement_number }}</a>
                        </td>
                        <td class="px-5 py-3">{{ $st->bankAccount?->bank_name ?? '-' }}</td>
                        <td class="px-5 py-3 text-xs">{{ \App\Support\DateFormat::format($st->period_from) }} - {{ \App\Support\DateFormat::format($st->period_to) }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($st->opening_balance, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-success-600">{{ \App\Support\Money::format($st->total_credit, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-error-600">{{ \App\Support\Money::format($st->total_debit, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 font-semibold">{{ \App\Support\Money::format($st->closing_balance, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $st->isConfirmed() ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($st->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :confirmUrl="! $st->isConfirmed() ? route('company.bank-statements.confirm', $st) : null"
                                confirmTitle="Confirm Statement"
                                :viewUrl="route('company.bank-statements.show', $st)"
                                :deleteUrl="! $st->isConfirmed() ? route('company.bank-statements.destroy', $st) : null"
                                :deleteConfirm="'Delete statement ' . $st->statement_number . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-5 py-8 text-center text-gray-500">No bank statements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $statements->links() }}</div>
</div>
@endsection
