@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Cash In-hand: {{ $cashInHand->user?->name ?? '-' }}</h1>
            <p class="text-sm text-gray-500">Site: {{ $cashInHand->site?->name ?? 'General' }} &bull; Current Balance: <strong>{{ \App\Support\Money::format($cashInHand->current_balance, $defaultCurrencyCode) }}</strong></p>
        </div>
        <a href="{{ route('company.cash-in-hand.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-xs text-gray-500">Total Cash IN</div>
            <div class="mt-1 text-xl font-bold text-success-600">{{ \App\Support\Money::format($totalIn ?? 0, $defaultCurrencyCode) }}</div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-xs text-gray-500">Total Cash OUT</div>
            <div class="mt-1 text-xl font-bold text-error-600">{{ \App\Support\Money::format($totalOut ?? 0, $defaultCurrencyCode) }}</div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-xs text-gray-500">Current Balance</div>
            <div class="mt-1 text-xl font-bold text-brand-600">{{ \App\Support\Money::format($cashInHand->current_balance, $defaultCurrencyCode) }}</div>
        </div>
    </div>

    @if ($cashInHand->is_active)
        <form method="POST" action="{{ route('company.cash-in-hand.transaction', $cashInHand) }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-6 dark:border-gray-800 dark:bg-white/[0.03]">
            @csrf
            <select name="type" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="in">Cash In (+)</option>
                <option value="out">Cash Out (-)</option>
            </select>
            <input type="number" step="0.01" min="0.01" name="amount" required placeholder="Amount *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <select name="bank_account_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">No Bank Link</option>
                @foreach ($bankAccounts as $ba)
                    <option value="{{ $ba->id }}">{{ $ba->bank_name }}</option>
                @endforeach
            </select>
            <input type="text" name="description" placeholder="Description..." class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Record</button>
        </form>
    @else
        <div class="rounded-xl border border-warning-200 bg-warning-50 px-4 py-3 text-sm text-warning-700">
            This Cash In-hand account is currently inactive. Activate it from the Cash In-hand list to record new transactions.
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3">Bank</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                    <th class="px-5 py-3 text-right">Balance After</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="px-5 py-3 text-xs">{{ \App\Support\DateFormat::format($tx->transaction_date) }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tx->type === 'in' ? 'bg-success-50 text-success-700' : 'bg-error-50 text-error-700' }}">
                                {{ strtoupper($tx->type) }}
                            </span>
                        </td>
                        <td class="px-5 py-3">{{ $tx->description ?: '-' }}</td>
                        <td class="px-5 py-3 text-xs">{{ $tx->bankAccount?->bank_name ?? '-' }}</td>
                        <td class="px-5 py-3 text-right font-medium">{{ \App\Support\Money::format($tx->amount, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ \App\Support\Money::format($tx->balance_after, $defaultCurrencyCode) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No cash transactions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $transactions->links() }}</div>
</div>
@endsection
