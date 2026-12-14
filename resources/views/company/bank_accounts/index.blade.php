@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Bank Accounts</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.bank-accounts.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="bank_name" required placeholder="Bank Name *" class="h-10 flex-1 min-w-[150px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="account_name" required placeholder="Account Name *" class="h-10 flex-1 min-w-[150px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="account_number" required placeholder="Account # *" class="h-10 w-44 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="number" step="0.01" name="opening_balance" value="0" class="h-10 w-32 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">+ Add Bank</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Bank</th><th class="px-5 py-3">Account</th><th class="px-5 py-3">Number</th><th class="px-5 py-3">Balance</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($bankAccounts as $b)
                    <tr><td class="px-5 py-3 font-medium">{{ $b->bank_name }}</td><td class="px-5 py-3">{{ $b->account_name }}</td><td class="px-5 py-3">{{ $b->account_number }}</td><td class="px-5 py-3">{{ number_format((float) $b->current_balance, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No bank accounts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
