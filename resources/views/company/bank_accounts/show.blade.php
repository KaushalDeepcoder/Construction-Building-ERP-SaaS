@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $bankAccount->bank_name }}</h1>
            <p class="text-sm text-gray-500">{{ $bankAccount->account_name }} &bull; {{ $bankAccount->account_number }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('company.bank-accounts.edit', $bankAccount) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            <a href="{{ route('company.bank-accounts.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Opening Balance</span><p class="font-medium">{{ \App\Support\Money::format($bankAccount->opening_balance, $defaultCurrencyCode) }}</p></div>
        <div><span class="text-xs text-gray-500">Current Balance</span><p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($bankAccount->current_balance, $defaultCurrencyCode) }}</p></div>
        <div><span class="text-xs text-gray-500">Status</span><p class="font-medium">{{ $bankAccount->is_active ? 'Active' : 'Inactive' }}</p></div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="border-b border-gray-200 px-5 py-3 text-sm font-semibold dark:border-gray-800">Recent Payments</div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Reference</th>
                    <th class="px-5 py-3">Party</th>
                    <th class="px-5 py-3">Direction</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($payments as $p)
                    <tr>
                        <td class="px-5 py-3 text-xs">{{ $p->payment_date?->format('d/m/Y') }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $p->reference_no }}</td>
                        <td class="px-5 py-3">{{ $p->party_type === 'customer' ? ($p->customer?->name ?? '-') : ($p->supplier?->name ?? '-') }}</td>
                        <td class="px-5 py-3 capitalize">{{ $p->direction }}</td>
                        <td class="px-5 py-3 text-right font-medium {{ $p->direction === 'inflow' ? 'text-success-600' : 'text-error-600' }}">
                            {{ \App\Support\Money::format($p->amount, $defaultCurrencyCode) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No payments for this account yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payments->links() }}</div>
</div>
@endsection
