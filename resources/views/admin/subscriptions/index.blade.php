@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscriptions</h1>
        <a href="{{ route('admin.subscriptions.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Assign Subscription</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Company</th>
                    <th class="px-5 py-3.5">Plan</th>
                    <th class="px-5 py-3.5">Cycle</th>
                    <th class="px-5 py-3.5">Amount</th>
                    <th class="px-5 py-3.5">Ends At</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($subscriptions as $sub)
                    <tr>
                        <td class="px-5 py-3.5 font-medium">{{ $sub->tenant?->name }}</td>
                        <td class="px-5 py-3.5">{{ $sub->plan?->name }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $sub->billing_cycle }}</td>
                        <td class="px-5 py-3.5">{{ $sub->currency }} {{ number_format((float) $sub->amount, 2) }}</td>
                        <td class="px-5 py-3.5">{{ $sub->ends_at?->format('Y-m-d') ?? '-' }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ str_replace('_', ' ', $sub->status) }}</td>
                        <td class="px-5 py-3.5 text-right"><a href="{{ route('admin.subscriptions.show', $sub) }}" class="text-xs font-medium text-brand-500 hover:underline">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-500">No subscriptions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $subscriptions->links() }}</div>
</div>
@endsection
