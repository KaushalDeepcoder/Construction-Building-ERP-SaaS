@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Cash Statement</h1>
            <p class="text-sm text-gray-500">User-wise or site-wise cash in-hand movements. Amounts in {{ $defaultCurrencyCode }}.</p>
        </div>
        <a href="{{ route('company.cash-in-hand.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Cash In-hand</a>
    </div>

    <form method="GET" action="{{ route('company.cash-in-hand.statement') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">User</label>
            <select name="user_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">Site</label>
            <select name="site_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All sites</option>
                @foreach ($sites as $s)
                    <option value="{{ $s->id }}" @selected((string) ($filters['site_id'] ?? '') === (string) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div class="flex items-end">
            <button type="submit" class="h-10 w-full rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Show statement</button>
        </div>
    </form>

    @if ($statement === null)
        <div class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-gray-700">
            Choose a user and/or a site to see their cash statement.
        </div>
    @else
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
            @foreach ([
                ['Opening', $statement['opening']],
                ['Given', $statement['totals']['given']],
                ['Received', $statement['totals']['received']],
                ['Spent', $statement['totals']['spent']],
                ['Returned', $statement['totals']['returned']],
                ['Closing', $statement['closing']],
            ] as [$label, $value])
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="text-xs text-gray-500">{{ $label }}</div>
                    <div class="mt-1 text-lg font-bold tabular-nums">{{ number_format($value, 2) }}</div>
                </div>
            @endforeach
        </div>
        @if (abs($statement['totals']['adjusted']) > 0.009)
            <p class="text-xs text-gray-500">Includes {{ number_format($statement['totals']['adjusted'], 2) }} of older manual adjustments.</p>
        @endif

        @include('company.cash_in_hand._statement-table', ['statement' => $statement, 'showHolder' => true])
    @endif
</div>
@endsection
