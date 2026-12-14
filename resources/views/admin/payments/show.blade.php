@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Payment {{ $payment->payment_reference }}</h1>
        <a href="{{ route('admin.payments.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div><strong>Company:</strong> {{ $payment->tenant?->name }}</div>
        <div><strong>Amount:</strong> {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div>
        <div><strong>Status:</strong> <span class="capitalize">{{ $payment->status }}</span></div>
        <div><strong>Receipt Number:</strong> {{ $payment->receipt_number ?? '-' }}</div>
        <div><strong>Transaction Ref:</strong> {{ $payment->transaction_reference ?? '-' }}</div>

        @if ($payment->status === 'pending')
            <div class="pt-4 flex flex-col gap-3 sm:flex-row">
                <form method="POST" action="{{ route('admin.payments.approve', $payment) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-success-600 px-4 py-2 font-medium text-white">Approve Payment</button>
                </form>
                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex flex-1 gap-2">
                    @csrf
                    <input type="text" name="rejection_reason" required placeholder="Rejection reason..." class="h-10 flex-1 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    <button type="submit" class="rounded-lg bg-error-600 px-4 py-2 font-medium text-white">Reject</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
