@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="cashInHandPage()">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Cash In-hand</h1>
        <p class="text-sm text-gray-500">Manage employee/site petty cash allocations, inflows, and outflows.</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    {{-- Top Toolbar --}}
    <form method="GET" action="{{ route('company.cash-in-hand.index') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px]">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search employee..."
                    style="padding-left: 2.35rem"
                    class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pr-3 text-sm focus:border-brand-500 focus:outline-none dark:border-gray-700"
                />
            </div>

            <div class="inline-flex items-center gap-2 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="2" y="6" width="20" height="12" rx="2" />
                    <path d="M16 12h2" />
                </svg>
                <span>Total held: {{ \App\Support\Money::format($totalHeld, $defaultCurrencyCode) }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="w-44">
                <select name="site_id" onchange="this.form.submit()" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All sites</option>
                    @foreach ($sites as $s)
                        <option value="{{ $s->id }}" @selected((string) request('site_id') === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-28">
                <select name="year" onchange="this.form.submit()" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected((int) $year === (int) $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <button
                type="button"
                @click="openModal('', '')"
                class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white shadow-xs transition hover:bg-brand-600"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                <span>Assign Cash</span>
            </button>
        </div>
    </form>

    {{-- Holders Table --}}
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 w-16">S.No</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3">Site</th>
                    <th class="px-4 py-3 text-right">Cash In ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Cash Out ({{ $year }})</th>
                    <th class="px-4 py-3 text-right">Current Balance ({{ $defaultCurrencyCode }})</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($holders as $h)
                    @php
                        $rowDate = $h->latest_tx_date ? \Carbon\Carbon::parse($h->latest_tx_date) : $h->created_at;
                    @endphp
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-xs text-gray-500">{{ ($holders->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($rowDate) }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('company.cash-in-hand.show', $h) }}" class="font-medium text-gray-900 hover:text-brand-600 dark:text-white">{{ $h->user?->name ?? '-' }}</a>
                            @if ($h->user?->email)
                                <div class="text-xs text-gray-400">{{ $h->user->email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $h->site?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">{{ number_format((float) ($h->cash_in_year ?? 0), 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">{{ number_format((float) ($h->cash_out_year ?? 0), 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white">{{ number_format((float) $h->current_balance, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <form method="POST" action="{{ route('company.cash-in-hand.toggle-status', $h) }}" class="inline-flex">
                                @csrf @method('PATCH')
                                <button
                                    type="submit"
                                    title="{{ $h->is_active ? 'Active — click to deactivate' : 'Inactive — click to activate' }}"
                                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full transition-colors {{ $h->is_active ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700' }}"
                                >
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $h->is_active ? 'translate-x-4' : 'translate-x-1' }}"></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2">
                                <a
                                    href="{{ route('company.cash-in-hand.show', $h) }}"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-md text-brand-600 transition hover:bg-brand-50 dark:hover:bg-brand-500/10"
                                    title="View Ledger"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>
                                <button
                                    type="button"
                                    @click="openModal('{{ $h->user_id }}', '{{ $h->site_id ?? '' }}')"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-md text-success-600 transition hover:bg-success-50 dark:hover:bg-success-500/10"
                                    title="Assign Cash"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-5 py-8 text-center text-gray-500">No cash in-hand records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $holders->links() }}</div>

    {{-- Assign Cash Modal --}}
    <div
        x-show="modalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        @keydown.escape.window="modalOpen = false"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900" @click.outside="modalOpen = false">
            <div class="flex items-center justify-between bg-brand-500 px-5 py-3.5 text-white">
                <h3 class="text-base font-semibold">Assign cash</h3>
                <button type="button" @click="modalOpen = false" class="rounded p-1 text-white/80 hover:bg-white/15 hover:text-white">&times;</button>
            </div>

            <form method="POST" action="{{ route('company.cash-in-hand.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Employee <span class="text-error-500">*</span></label>
                    <select name="user_id" id="assign-cash-user" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select employee</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Site <span class="text-error-500">*</span></label>
                    <select name="site_id" id="assign-cash-site" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select site</option>
                        @foreach ($sites as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Amount <span class="text-error-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Date <span class="text-error-500">*</span></label>
                        <input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Description</label>
                    <input type="text" name="description" placeholder="Optional note..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" @click="modalOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">
                        <span>✓</span>
                        <span>Assign</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cashInHandPage() {
    return {
        modalOpen: {{ $errors->any() ? 'true' : 'false' }},
        openModal(userId, siteId) {
            this.modalOpen = true;
            this.$nextTick(() => {
                const userSel = document.getElementById('assign-cash-user');
                const siteSel = document.getElementById('assign-cash-site');
                if (userSel) {
                    userSel.value = userId || '';
                    userSel.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (siteSel) {
                    siteSel.value = siteId || '';
                    siteSel.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }
    };
}
</script>
@endsection
