@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Invoice {{ $invoice->invoice_number }}</h1>
        <a href="{{ route('company.billing.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back to Billing</a>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div><strong>Company:</strong> {{ $invoice->tenant?->name }}</div>
        <div><strong>Plan:</strong> {{ $invoice->subscription?->plan?->name }}</div>
        <div><strong>Subtotal:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</div>
        <div><strong>Tax:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</div>
        <div><strong>Total:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->total_amount, 2) }}</div>
        <div><strong>Status:</strong> <span class="capitalize">{{ $invoice->status }}</span></div>
    </div>
</div>
@endsection
