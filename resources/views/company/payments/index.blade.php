@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Payments (Receipts &amp; Vendor Payouts)</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.payments.store') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-5 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="reference_no" required placeholder="Payment Ref *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="party_type" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="customer">Customer Receipt</option><option value="supplier">Supplier Payment</option></select>
        <select name="customer_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Select Customer</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <select name="supplier_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Select Supplier</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <select name="bank_account_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Cash</option>@foreach ($bankAccounts as $b)<option value="{{ $b->id }}">{{ $b->bank_name }}</option>@endforeach</select>
        <input type="number" step="0.01" name="amount" required placeholder="Amount *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="payment_method" value="bank_transfer" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white sm:col-span-4 sm:w-48">Record Payment</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Ref #</th><th class="px-5 py-3">Party</th><th class="px-5 py-3">Direction</th><th class="px-5 py-3">Amount</th><th class="px-5 py-3">Date</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($payments as $pay)
                    <tr><td class="px-5 py-3 font-medium">{{ $pay->reference_no }}</td><td class="px-5 py-3">{{ $pay->customer?->name ?? $pay->supplier?->name }}</td><td class="px-5 py-3 capitalize">{{ $pay->direction }}</td><td class="px-5 py-3">{{ number_format((float) $pay->amount, 2) }}</td><td class="px-5 py-3">{{ $pay->payment_date?->format('Y-m-d') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
