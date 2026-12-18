@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="cashInHandPage" data-open-on-load="{{ $errors->any() ? '1' : '0' }}">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Cash In-hand</h1>
            <p class="text-sm text-gray-500">Cash given to site users, what they spent, returned, and still hold. Amounts in {{ $defaultCurrencyCode }}.</p>
        </div>
        <a href="{{ route('company.cash-in-hand.statement') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cash Statement</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('company.cash-in-hand.index') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px]">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search employee..."
                    class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-3 text-sm focus:border-brand-500 focus:outline-none dark:border-gray-700" />
            </div>

            <div class="inline-flex items-center gap-2 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                <span>Total held: {{ \App\Support\Money::format($totalHeld, $defaultCurrencyCode) }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <select name="user_id" data-auto-submit class="h-10 w-44 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="site_id" data-auto-submit class="h-10 w-44 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All sites</option>
                @foreach ($sites as $s)
                    <option value="{{ $s->id }}" @selected((string) request('site_id') === (string) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <select name="year" data-auto-submit class="h-10 w-28 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected((int) $year === (int) $y)>{{ $y }}</option>
                @endforeach
            </select>
            <button type="button" @click="openModal('', '')" class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-xs transition hover:bg-brand-600">
                <span>+ Give Cash</span>
            </button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Site</th>
                    <th class="px-4 py-3">Last activity</th>
                    <th class="px-4 py-3 text-right">Given ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Received ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Spent ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Returned ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Balance now</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($holders as $h)
                    @php
                        $t = $totals[$h->id];
                        $rowDate = $h->latest_tx_date ? \Carbon\Carbon::parse($h->latest_tx_date) : $h->created_at;
                    @endphp
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3">
                            <a href="{{ route('company.cash-in-hand.show', $h) }}" class="font-medium text-gray-900 hover:text-brand-600 dark:text-white">{{ $h->user?->name ?? '-' }}</a>
                            @if ($h->user?->email)
                                <div class="text-xs text-gray-400">{{ $h->user->email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $h->site?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($rowDate) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($t['given'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($t['received'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-error-600">{{ number_format($t['spent'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($t['returned'], 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format((float) $h->current_balance, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <form method="POST" action="{{ route('company.cash-in-hand.toggle-status', $h) }}" class="inline-flex">
                                @csrf @method('PATCH')
                                <button type="submit" title="{{ $h->is_active ? 'Active — click to deactivate' : 'Inactive — click to activate' }}"
                                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full transition-colors {{ $h->is_active ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700' }}">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $h->is_active ? 'translate-x-4' : 'translate-x-1' }}"></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-3 text-xs font-medium">
                                <a href="{{ route('company.cash-in-hand.show', $h) }}" class="text-brand-600 hover:underline">Ledger</a>
                                @if ($h->is_active)
                                    <button type="button" @click="openModal('{{ $h->user_id }}', '{{ $h->site_id ?? '' }}')" class="text-success-600 hover:underline">Give cash</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-5 py-8 text-center text-gray-500">No cash holders yet. Use “Give Cash” to hand cash to a site user.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $holders->links() }}</div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs" @keydown.escape.window="modalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900" @click.outside="modalOpen = false">
            <div class="flex items-center justify-between bg-brand-500 px-5 py-3.5 text-white">
                <h3 class="text-base font-semibold">Give cash</h3>
                <button type="button" @click="modalOpen = false" class="rounded p-1 text-white/80 hover:bg-white/15 hover:text-white">&times;</button>
            </div>

            <form method="POST" action="{{ route('company.cash-in-hand.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Employee <span class="text-error-500">*</span></label>
                    <select name="user_id" x-ref="user" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select employee</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((string) old('user_id') === (string) $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Site <span class="text-error-500">*</span></label>
                    <select name="site_id" x-ref="site" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select site</option>
                        @foreach ($sites as $s)
                            <option value="{{ $s->id }}" @selected((string) old('site_id') === (string) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-gray-500">The employee must be assigned to this site.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Amount ({{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Date <span class="text-error-500">*</span></label>
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Withdrawn from</label>
                    <select name="bank_account_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Office cash</option>
                        @foreach ($bankAccounts as $ba)
                            <option value="{{ $ba->id }}" @selected((string) old('bank_account_id') === (string) $ba->id)>{{ $ba->bank_name }} ({{ $ba->account_number }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="Optional note..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" @click="modalOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Give cash</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
