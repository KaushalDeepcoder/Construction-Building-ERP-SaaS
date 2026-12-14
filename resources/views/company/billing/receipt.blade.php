@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Payment Receipt {{ $payment->receipt_number }}</h1>
        <a href="{{ route('company.billing.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back to Billing</a>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div><strong>Company:</strong> {{ $payment->tenant?->name }}</div>
        <div><strong>Payment Reference:</strong> {{ $payment->payment_reference }}</div>
        <div><strong>Amount Paid:</strong> {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div>
        <div><strong>Method:</strong> {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</div>
        <div><strong>Paid At:</strong> {{ $payment->paid_at?->format('Y-m-d H:i') }}</div>
    </div>
</div>
@endsection
