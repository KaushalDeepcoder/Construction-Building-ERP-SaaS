@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Customer Statement</h1>

    <form method="GET" action="{{ route('company.statements.customers') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="sm:col-span-2">
            <select name="customer_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected($selectedCustomer?->id === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Load Statement</button>
    </form>

    @if ($selectedCustomer && $statement)
        <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <div><span class="text-xs text-gray-500">Customer</span><p class="font-semibold">{{ $selectedCustomer->name }}</p></div>
            <div><span class="text-xs text-gray-500">Opening Balance{{ request('date_from') ? ' ('.request('date_from').')' : '' }}</span><p class="font-semibold">{{ \App\Support\Money::format($statement['opening'], $defaultCurrencyCode) }}</p></div>
            <div><span class="text-xs text-gray-500">Billed (Orders &amp; Invoices)</span><p class="font-semibold">{{ \App\Support\Money::format($statement['total_debit'], $defaultCurrencyCode) }}</p></div>
            <div><span class="text-xs text-gray-500">Received</span><p class="font-semibold text-success-600">{{ \App\Support\Money::format($statement['total_credit'], $defaultCurrencyCode) }}</p></div>
            <div><span class="text-xs text-gray-500">Closing Balance</span><p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($statement['closing'], $defaultCurrencyCode) }}</p></div>
        </div>
        <p class="text-xs text-gray-500">All amounts in {{ $defaultCurrencyCode }} (base currency). Foreign-currency orders are converted at their own exchange rate.</p>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3 text-right">Debit (Billed)</th>
                        <th class="px-5 py-3 text-right">Credit (Received)</th>
                        <th class="px-5 py-3 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr class="bg-gray-50 dark:bg-white/[0.02]">
                        <td class="px-5 py-3 text-xs">{{ request('date_from') ?: '—' }}</td>
                        <td class="px-5 py-3 font-medium" colspan="4">Opening balance</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ \App\Support\Money::format($statement['opening'], $defaultCurrencyCode) }}</td>
                    </tr>
                    @forelse ($statement['entries'] as $row)
                        <tr>
                            <td class="px-5 py-3 text-xs">{{ $row['date'] }}</td>
                            <td class="px-5 py-3">{{ $row['type'] }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $row['reference'] }}</td>
                            <td class="px-5 py-3 text-right">{{ $row['debit'] > 0 ? \App\Support\Money::format($row['debit'], $defaultCurrencyCode) : '-' }}</td>
                            <td class="px-5 py-3 text-right text-success-600">{{ $row['credit'] > 0 ? \App\Support\Money::format($row['credit'], $defaultCurrencyCode) : '-' }}</td>
                            <td class="px-5 py-3 text-right font-semibold">{{ \App\Support\Money::format($row['balance'], $defaultCurrencyCode) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No transactions found for this customer.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t border-gray-200 font-semibold dark:border-gray-800">
                    <tr>
                        <td class="px-5 py-3" colspan="3">Totals / closing balance</td>
                        <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($statement['total_debit'], $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-right text-success-600">{{ \App\Support\Money::format($statement['total_credit'], $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($statement['closing'], $defaultCurrencyCode) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
@endsection
