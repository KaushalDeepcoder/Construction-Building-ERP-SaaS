@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Chart of Accounts</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.accounts.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="code" required placeholder="Code *" class="h-10 w-28 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="name" required placeholder="Account Name *" class="h-10 flex-1 min-w-[180px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="type" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach (['asset', 'liability', 'equity', 'income', 'expense'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select>
        <input type="number" step="0.01" name="opening_balance" value="0" class="h-10 w-32 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">+ Add Account</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Code</th><th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Balance</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($accounts as $a)
                    <tr><td class="px-5 py-3">{{ $a->code }}</td><td class="px-5 py-3 font-medium">{{ $a->name }}</td><td class="px-5 py-3 capitalize">{{ $a->type }}</td><td class="px-5 py-3">{{ number_format((float) $a->current_balance, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No accounts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
