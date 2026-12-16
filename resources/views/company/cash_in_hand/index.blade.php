@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Cash In-hand</h1>
            <p class="text-sm text-gray-500">Manage employee/site cash holders and track cash inflows and outflows.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.cash-in-hand.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <select name="user_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Employee / Holder *</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">General (No Site)</option>
            @foreach ($sites as $s)
                <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
        <input type="number" step="0.01" min="0" name="initial_amount" placeholder="Initial Cash ({{ $defaultCurrencyCode }})" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">+ Add / Allocate Cash</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Holder</th>
                    <th class="px-5 py-3">Site</th>
                    <th class="px-5 py-3">Current Balance</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($holders as $h)
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.cash-in-hand.show', $h) }}" class="text-brand-600 hover:underline">{{ $h->user?->name ?? '-' }}</a>
                        </td>
                        <td class="px-5 py-3">{{ $h->site?->name ?? 'General' }}</td>
                        <td class="px-5 py-3 font-semibold">{{ \App\Support\Money::format($h->current_balance, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $h->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $h->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('company.cash-in-hand.show', $h) }}" class="text-xs font-medium text-brand-500 hover:underline">Ledger / Cash In-Out</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No cash in-hand holders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $holders->links() }}</div>
</div>
@endsection
