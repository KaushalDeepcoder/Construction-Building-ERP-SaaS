@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Assign Subscription</h1>
        <a href="{{ route('admin.subscriptions.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('admin.subscriptions.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium">Company *</label>
            <select name="tenant_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Plan *</label>
            <select name="plan_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($plans as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->currency }} {{ $p->monthly_price }}/mo)</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="mb-1 block text-sm font-medium">Billing Cycle *</label>
                <select name="billing_cycle" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="trial">Trial</option>
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Initial Status *</label>
                <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="trial">Trial</option>
                    <option value="active">Active</option>
                    <option value="pending_payment">Pending Payment</option>
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Notes</label>
            <textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700"></textarea>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Create Subscription</button></div>
    </form>
</div>
@endsection
