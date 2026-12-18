@extends('layouts.app')

@section('content')
@php
    $isCustomer = $payment->kind === \App\Models\FinancePayment::KIND_CUSTOMER_RECEIPT;
    $backUrl = $isCustomer ? route('company.customer-payments.index') : route('company.supplier-payments.index');
    $docLabel = $payment->order?->order_number
        ?? $payment->salesInvoice?->number
        ?? $payment->purchase?->reference_no
        ?? '-';
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $payment->number }}</h1>
            <p class="text-sm text-gray-500">{{ $isCustomer ? 'Customer Receipt' : 'Supplier Payment' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $backUrl }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Back</a>
            @if ($payment->status === 'draft')
                <form method="POST" action="{{ route('company.payments.confirm', $payment) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Confirm Payment</button>
                </form>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-3 dark:border-gray-800 dark:bg-white/[0.03]">
        <div>
            <span class="text-xs text-gray-500">Status</span>
            <p class="font-semibold capitalize">{{ $payment->status }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Date</span>
            <p class="font-semibold">{{ \App\Support\DateFormat::format($payment->payment_date) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Method</span>
            <p class="font-semibold capitalize">{{ str_replace('_', ' ', $payment->method) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">{{ $isCustomer ? 'Customer' : 'Supplier' }}</span>
            <p class="font-semibold">{{ $isCustomer ? ($payment->customer?->name ?? '-') : ($payment->supplier?->name ?? '-') }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Document</span>
            <p class="font-semibold font-mono text-sm">{{ $docLabel }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Account</span>
            <p class="font-semibold">
                @if ($payment->bankAccount)
                    {{ $payment->bankAccount->bank_name }} ({{ $payment->bankAccount->account_number }})
                @elseif ($payment->cashInHand)
                    Cash: {{ $payment->cashInHand->user?->name ?? '#' }} @if($payment->cashInHand->site) — {{ $payment->cashInHand->site->name }} @endif
                @else
                    -
                @endif
            </p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Cash Amount</span>
            <p class="text-lg font-bold">{{ \App\Support\Money::format($payment->amount, $defaultCurrencyCode) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Withholding VAT</span>
            <p class="font-semibold">{{ \App\Support\Money::format($payment->withholding_vat_amount, $defaultCurrencyCode) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Withholding Tax</span>
            <p class="font-semibold">{{ \App\Support\Money::format($payment->withholding_tax_amount, $defaultCurrencyCode) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Settlement Total</span>
            <p class="text-lg font-bold text-brand-600">{{ \App\Support\Money::format($payment->settledAmount(), $defaultCurrencyCode) }}</p>
        </div>
        <div>
            <span class="text-xs text-gray-500">Reference</span>
            <p class="font-semibold">{{ $payment->reference ?: '-' }}</p>
        </div>
        <div class="sm:col-span-3">
            <span class="text-xs text-gray-500">Notes</span>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $payment->notes ?: '-' }}</p>
        </div>
    </div>
</div>
@endsection
