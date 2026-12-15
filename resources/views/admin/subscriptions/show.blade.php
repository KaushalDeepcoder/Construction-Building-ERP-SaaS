@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscription #{{ $subscription->id }}</h1>
            <p class="text-sm text-gray-500">{{ $subscription->tenant?->name }} &bull; {{ $subscription->plan?->name }} ({{ $subscription->billing_cycle }}) &bull; Ends: {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.subscriptions.status', $subscription) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach (['trial', 'active', 'pending_payment', 'expired', 'cancelled', 'suspended'] as $st)
                        <option value="{{ $st }}" @selected($subscription->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Update Status</button>
            </form>
            <form method="POST" action="{{ route('admin.subscriptions.renew', $subscription) }}" onsubmit="return confirm('Renew this subscription?')">
                @csrf
                <button type="submit" class="h-10 rounded-lg bg-success-600 px-4 text-sm font-medium text-white">Renew</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 text-base font-semibold">Upgrade / Downgrade Plan</h3>
        <form method="POST" action="{{ route('admin.subscriptions.change-plan', $subscription) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <select name="plan_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($plans ?? [] as $p)
                    <option value="{{ $p->id }}" @selected($subscription->plan_id === $p->id)>{{ $p->name }} (${{ $p->monthly_price }}/mo)</option>
                @endforeach
            </select>
            <select name="billing_cycle" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="monthly" @selected($subscription->billing_cycle === 'monthly')>Monthly</option>
                <option value="yearly" @selected($subscription->billing_cycle === 'yearly')>Yearly</option>
            </select>
            <button type="submit" class="h-10 rounded-lg bg-gray-800 px-4 text-sm font-medium text-white dark:bg-brand-500">Change Plan</button>
        </form>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="mb-3 text-base font-semibold">History</h3>
        <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
            @forelse ($subscription->histories as $h)
                <li class="flex justify-between py-2">
                    <span class="capitalize">{{ str_replace('_', ' ', $h->action) }} ({{ $h->from_status ?? '-' }} &rarr; {{ $h->to_status }})</span>
                    <span class="text-xs text-gray-500">{{ $h->created_at?->format('Y-m-d H:i') }}</span>
                </li>
            @empty
                <li class="py-2 text-gray-500">No history recorded.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
