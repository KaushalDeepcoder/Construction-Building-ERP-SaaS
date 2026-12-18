@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Cash In-hand: {{ $cashInHand->user?->name ?? '-' }}</h1>
            <p class="text-sm text-gray-500">Site: {{ $cashInHand->site?->name ?? 'General' }} &bull; Amounts in {{ $defaultCurrencyCode }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('company.cash-in-hand.statement', ['user_id' => $cashInHand->user_id]) }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">All sites of this user</a>
            <a href="{{ route('company.cash-in-hand.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ([
            ['Given', $lifetime['given'], 'text-gray-900 dark:text-white'],
            ['Received from customers', $lifetime['received'], 'text-gray-900 dark:text-white'],
            ['Spent', $lifetime['spent'], 'text-error-600'],
            ['Returned', $lifetime['returned'], 'text-gray-900 dark:text-white'],
            ['Balance now', (float) $cashInHand->current_balance, 'text-brand-600'],
        ] as [$label, $value, $tone])
            <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="text-xs text-gray-500">{{ $label }}</div>
                <div class="mt-1 text-xl font-bold tabular-nums {{ $tone }}">{{ number_format($value, 2) }}</div>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('company.cash-in-hand.transaction', $cashInHand) }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <select name="action" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            @if ($cashInHand->is_active)
                <option value="allocate" @selected(old('action') === 'allocate')>Give more cash (+)</option>
            @endif
            <option value="return" @selected(old('action') === 'return')>Cash returned (−)</option>
        </select>
        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="Amount *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="bank_account_id" title="Bank the cash is withdrawn from / deposited to" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Office cash</option>
            @foreach ($bankAccounts as $ba)
                <option value="{{ $ba->id }}" @selected((string) old('bank_account_id') === (string) $ba->id)>{{ $ba->bank_name }}</option>
            @endforeach
        </select>
        <input type="text" name="description" value="{{ old('description') }}" placeholder="Description..." class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Record</button>
    </form>
    @unless ($cashInHand->is_active)
        <p class="text-xs text-warning-700">This holder is inactive: they can only return cash. Activate it from the Cash In-hand list to give more.</p>
    @endunless

    <form method="GET" action="{{ route('company.cash-in-hand.show', $cashInHand) }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <button type="submit" class="h-10 rounded-lg border border-gray-300 px-4 text-sm font-medium hover:bg-gray-50 dark:border-gray-700">Filter</button>
    </form>

    @include('company.cash_in_hand._statement-table', ['statement' => $statement, 'showHolder' => false])
</div>
@endsection
