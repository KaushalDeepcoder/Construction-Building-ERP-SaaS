@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Statement #{{ $bankStatement->statement_number }}</h1>
            <p class="text-sm text-gray-500">
                {{ $bankStatement->bankAccount?->bank_name }} &bull;
                {{ $bankStatement->period_from?->format('d/m/Y') }} – {{ $bankStatement->period_to?->format('d/m/Y') }} &bull;
                Status: {{ ucfirst($bankStatement->status) }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if (! $bankStatement->isConfirmed())
                <form method="POST" action="{{ route('company.bank-statements.confirm', $bankStatement) }}" class="inline">
                    @csrf
                    <button class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700">Confirm Statement</button>
                </form>
            @endif
            <a href="{{ route('company.bank-statements.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Opening Balance</span><p class="font-semibold">{{ \App\Support\Money::format($bankStatement->opening_balance, $defaultCurrencyCode) }}</p></div>
        <div><span class="text-xs text-gray-500">Total Credit</span><p class="font-semibold text-success-600">{{ \App\Support\Money::format($bankStatement->total_credit, $defaultCurrencyCode) }}</p></div>
        <div><span class="text-xs text-gray-500">Total Debit</span><p class="font-semibold text-error-600">{{ \App\Support\Money::format($bankStatement->total_debit, $defaultCurrencyCode) }}</p></div>
        <div><span class="text-xs text-gray-500">Closing Balance</span><p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($bankStatement->closing_balance, $defaultCurrencyCode) }}</p></div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3">Reference</th>
                    <th class="px-5 py-3 text-right">Debit</th>
                    <th class="px-5 py-3 text-right">Credit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($bankStatement->lines as $line)
                    <tr>
                        <td class="px-5 py-3 text-xs">{{ $line->line_date?->format('d/m/Y') }}</td>
                        <td class="px-5 py-3 font-medium">{{ $line->description }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $line->reference ?: '-' }}</td>
                        <td class="px-5 py-3 text-right text-error-600">{{ $line->debit > 0 ? \App\Support\Money::format($line->debit, $defaultCurrencyCode) : '-' }}</td>
                        <td class="px-5 py-3 text-right text-success-600">{{ $line->credit > 0 ? \App\Support\Money::format($line->credit, $defaultCurrencyCode) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No statement lines.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
