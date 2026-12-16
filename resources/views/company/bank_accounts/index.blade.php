@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Bank Accounts</h1>
            <p class="text-sm text-gray-500">Manage company bank accounts, opening balances, and transaction history.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.bank-accounts.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-5 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="bank_name" value="{{ old('bank_name') }}" required placeholder="Bank Name *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="account_name" value="{{ old('account_name') }}" required placeholder="Account Name *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="account_number" value="{{ old('account_number') }}" required placeholder="Account Number *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance') }}" placeholder="Opening Balance" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">+ Add Bank Account</button>
    </form>

    <x-erp.filter-toolbar :action="route('company.bank-accounts.index')" searchPlaceholder="Search bank name, account name, number..." :resetUrl="route('company.bank-accounts.index')">
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Bank Name</th>
                    <th class="px-5 py-3">Account Name</th>
                    <th class="px-5 py-3">Account Number</th>
                    <th class="px-5 py-3">Opening Balance</th>
                    <th class="px-5 py-3">Current Balance</th>
                    <th class="px-5 py-3 text-center">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($bankAccounts as $ba)
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.bank-accounts.show', $ba) }}" class="text-brand-600 hover:underline">{{ $ba->bank_name }}</a>
                        </td>
                        <td class="px-5 py-3">{{ $ba->account_name }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $ba->account_number }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($ba->opening_balance, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 font-semibold">{{ \App\Support\Money::format($ba->current_balance, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-center">
                            <form method="POST" action="{{ route('company.bank-accounts.toggle-status', $ba) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $ba->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $ba->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :viewUrl="route('company.bank-accounts.show', $ba)"
                                :editUrl="route('company.bank-accounts.edit', $ba)"
                                :deleteUrl="route('company.bank-accounts.destroy', $ba)"
                                :deleteConfirm="'Delete bank account ' . $ba->bank_name . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No bank accounts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $bankAccounts->links() }}</div>
</div>
@endsection
