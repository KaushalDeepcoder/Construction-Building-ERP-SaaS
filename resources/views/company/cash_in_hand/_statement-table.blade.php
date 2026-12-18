{{-- Expects: $statement (CashInHandService::statement), $defaultCurrencyCode, $showHolder (bool) --}}
<div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
            <tr>
                <th class="px-4 py-3">Date</th>
                @if ($showHolder)
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Site</th>
                @endif
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Details</th>
                <th class="px-4 py-3 text-right">In ({{ $defaultCurrencyCode }})</th>
                <th class="px-4 py-3 text-right">Out ({{ $defaultCurrencyCode }})</th>
                <th class="px-4 py-3 text-right">Balance</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr class="bg-gray-50/60 dark:bg-white/[0.02]">
                <td class="px-4 py-2.5 text-xs font-semibold uppercase text-gray-500" colspan="{{ $showHolder ? 7 : 5 }}">Opening balance</td>
                <td class="px-4 py-2.5 text-right font-semibold tabular-nums">{{ number_format($statement['opening'], 2) }}</td>
            </tr>
            @forelse ($statement['entries'] as $row)
                @php $tx = $row['transaction']; @endphp
                <tr>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ \App\Support\DateFormat::format($row['date']) }}</td>
                    @if ($showHolder)
                        <td class="px-4 py-2.5">{{ $row['holder'] ?? '—' }}</td>
                        <td class="px-4 py-2.5">{{ $row['site'] ?? '—' }}</td>
                    @endif
                    <td class="px-4 py-2.5">
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $tx->type === 'in' ? 'bg-success-50 text-success-700 dark:bg-success-500/10' : 'bg-error-50 text-error-700 dark:bg-error-500/10' }}">{{ $row['label'] }}</span>
                    </td>
                    <td class="px-4 py-2.5">
                        {{ $row['description'] ?: '—' }}
                        @if ($tx->bankAccount)
                            <div class="text-xs text-gray-400">{{ $tx->type === 'in' ? 'From' : 'To' }} {{ $tx->bankAccount->bank_name }}</div>
                        @endif
                        @if ($tx->expense)
                            <a href="{{ route('company.expenses.edit', $tx->expense) }}" class="text-xs text-brand-600 hover:underline">Expense #{{ $tx->expense->id }}</a>
                        @elseif ($tx->financePayment)
                            <a href="{{ route('company.payments.show', $tx->financePayment) }}" class="text-xs text-brand-600 hover:underline">{{ $tx->financePayment->number }}</a>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right tabular-nums text-success-700">{{ $row['in'] > 0 ? number_format($row['in'], 2) : '' }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums text-error-600">{{ $row['out'] > 0 ? number_format($row['out'], 2) : '' }}</td>
                    <td class="px-4 py-2.5 text-right font-medium tabular-nums">{{ number_format($row['balance'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showHolder ? 8 : 6 }}" class="px-4 py-6 text-center text-gray-500">No cash movements in this period.</td></tr>
            @endforelse
        </tbody>
        <tfoot class="border-t border-gray-200 bg-gray-50/70 font-semibold dark:border-gray-800 dark:bg-white/[0.02]">
            <tr>
                <td class="px-4 py-3 text-xs uppercase text-gray-500" colspan="{{ $showHolder ? 7 : 5 }}">Closing balance</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ number_format($statement['closing'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
