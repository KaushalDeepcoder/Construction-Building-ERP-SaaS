@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Expenses</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.expenses.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="title" required placeholder="Expense Title *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="category" required placeholder="Category / Cost Head *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="number" step="0.01" name="amount" required placeholder="Amount *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">General (No Site)</option>@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <select name="bank_account_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Cash / Unlinked</option>@foreach ($bankAccounts as $b)<option value="{{ $b->id }}">{{ $b->bank_name }}</option>@endforeach</select>
        <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white sm:col-span-3 sm:w-48">Record Expense</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Title</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Site</th><th class="px-5 py-3">Amount</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($expenses as $e)
                    <tr><td class="px-5 py-3">{{ $e->expense_date?->format('Y-m-d') }}</td><td class="px-5 py-3 font-medium">{{ $e->title }}</td><td class="px-5 py-3">{{ $e->category }}</td><td class="px-5 py-3">{{ $e->site?->name ?? 'General' }}</td><td class="px-5 py-3">{{ number_format((float) $e->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No expenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
