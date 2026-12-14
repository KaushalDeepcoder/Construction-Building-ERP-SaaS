@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscription Plans</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Configure dynamic plans, pricing, limits, and ERP modules.</p>
        </div>
        <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ New Plan</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @error('plan')
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>
    @enderror

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800 dark:text-gray-400">
                <tr>
                    <th class="px-5 py-3.5">Plan</th>
                    <th class="px-5 py-3.5">Monthly / Yearly</th>
                    <th class="px-5 py-3.5">Trial</th>
                    <th class="px-5 py-3.5">Limits</th>
                    <th class="px-5 py-3.5">Subscriptions</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($plans as $plan)
                    <tr>
                        <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-white/90">{{ $plan->name }}</td>
                        <td class="px-5 py-3.5">{{ $plan->currency }} {{ number_format((float) $plan->monthly_price, 2) }} / {{ number_format((float) $plan->yearly_price, 2) }}</td>
                        <td class="px-5 py-3.5">{{ $plan->trial_days }} days</td>
                        <td class="px-5 py-3.5 text-xs text-gray-500">
                            Users: {{ $plan->getLimit('max_users') ?? 'N/A' }} &bull; Sites: {{ $plan->getLimit('max_sites') ?? 'N/A' }}
                        </td>
                        <td class="px-5 py-3.5">{{ $plan->subscriptions_count }}</td>
                        <td class="px-5 py-3.5">
                            <form method="POST" action="{{ route('admin.plans.toggle-status', $plan) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $plan->is_active ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route('admin.plans.edit', $plan) }}" class="text-xs font-medium text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-error-500 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-500">No subscription plans created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $plans->links() }}</div>
</div>
@endsection
