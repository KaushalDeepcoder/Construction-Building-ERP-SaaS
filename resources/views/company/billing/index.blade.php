@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscription &amp; Billing</h1>
        <p class="mt-1 text-sm text-gray-500">Manage your plan, renewals, invoices, and manual payment submissions.</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs uppercase text-gray-500">Current Subscription</p>
                <h2 class="mt-1 text-xl font-bold text-gray-800 dark:text-white">
                    {{ $subscription?->plan?->name ?? 'No Active Plan' }}
                </h2>
                @if ($subscription)
                    <p class="mt-1 text-sm text-gray-500">
                        Cycle: <span class="capitalize">{{ $subscription->billing_cycle }}</span> &bull;
                        Status: <span class="font-medium capitalize">{{ str_replace('_', ' ', $subscription->status) }}</span> &bull;
                        Ends: {{ ($subscription->trial_ends_at ?? $subscription->ends_at)?->format('Y-m-d') ?? '-' }}
                    </p>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('company.billing.subscribe') }}" class="mt-5 grid grid-cols-1 gap-3 border-t border-gray-100 pt-5 sm:grid-cols-3 dark:border-gray-800">
            @csrf
            <select name="plan_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected($subscription?->plan_id === $plan->id)>
                        {{ $plan->name }} ({{ $plan->currency }} {{ $plan->monthly_price }}/mo | {{ $plan->yearly_price }}/yr)
                    </option>
                @endforeach
            </select>
            <select name="billing_cycle" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="monthly">Monthly</option>
                <option value="yearly">Yearly</option>
            </select>
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">
                {{ $subscription ? 'Switch / Renew Plan' : 'Subscribe' }}
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-base font-semibold">Submit Manual Payment</h3>
            <form method="POST" action="{{ route('company.billing.payments.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium">Invoice (optional)</label>
                    <select name="invoice_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">General Payment</option>
                        @foreach ($invoices->where('status', '!=', 'paid') as $inv)
                            <option value="{{ $inv->id }}">{{ $inv->invoice_number }} ({{ $inv->currency }} {{ $inv->total_amount }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="mb-1 block text-xs font-medium">Amount *</label><input type="number" step="0.01" name="amount" value="{{ $subscription?->amount ?? 0 }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
                    <div><label class="mb-1 block text-xs font-medium">Method *</label><select name="payment_method" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="bank_transfer">Bank Transfer</option><option value="cheque">Cheque</option><option value="cash">Cash</option></select></div>
                </div>
                <div><label class="mb-1 block text-xs font-medium">Transaction Reference *</label><input type="text" name="transaction_reference" required placeholder="UTR / Cheque / Ref #" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
                <div><label class="mb-1 block text-xs font-medium">Payment Proof (PDF/Image)</label><input type="file" name="proof" class="text-xs" /></div>
                <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Submit Payment</button>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-base font-semibold">Invoices &amp; Payments</h3>
            <div class="space-y-4 text-sm">
                <div>
                    <h4 class="mb-2 text-xs font-semibold uppercase text-gray-500">Invoices</h4>
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($invoices as $inv)
                            <li class="flex justify-between py-2">
                                <a href="{{ route('company.billing.invoices.show', $inv) }}" class="text-brand-500 hover:underline">{{ $inv->invoice_number }}</a>
                                <span>{{ $inv->currency }} {{ $inv->total_amount }} ({{ ucfirst($inv->status) }})</span>
                            </li>
                        @empty
                            <li class="py-2 text-gray-500">No invoices yet.</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <h4 class="mb-2 text-xs font-semibold uppercase text-gray-500">Payments</h4>
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($payments as $pay)
                            <li class="flex justify-between py-2">
                                <span>{{ $pay->payment_reference }} ({{ ucfirst($pay->status) }})</span>
                                @if ($pay->status === 'approved')
                                    <a href="{{ route('company.billing.payments.receipt', $pay) }}" class="text-brand-500 hover:underline">Receipt</a>
                                @else
                                    <span>{{ $pay->currency }} {{ $pay->amount }}</span>
                                @endif
                            </li>
                        @empty
                            <li class="py-2 text-gray-500">No payments submitted yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
