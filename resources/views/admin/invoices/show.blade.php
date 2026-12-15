@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Invoice {{ $invoice->invoice_number }}</h1>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.invoices.print', $invoice) }}" target="_blank" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium dark:border-gray-700">Print / PDF</a>
            <a href="{{ route('admin.invoices.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-3 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div><strong>Company:</strong> {{ $invoice->tenant?->name }}</div>
        <div><strong>Plan:</strong> {{ $invoice->subscription?->plan?->name }}</div>
        <div><strong>Subtotal:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</div>
        <div><strong>Tax:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</div>
        <div><strong>Total:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->total_amount, 2) }}</div>
        <div><strong>Status:</strong> <span class="capitalize">{{ $invoice->status }}</span></div>

        @if ($invoice->status !== 'paid' && $invoice->status !== 'void')
            <div class="pt-4 flex gap-3">
                <form method="POST" action="{{ route('admin.invoices.mark-paid', $invoice) }}">@csrf<button type="submit" class="rounded-lg bg-success-600 px-4 py-2 font-medium text-white">Mark Paid</button></form>
                <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" onsubmit="return confirm('Void this invoice?')">@csrf<button type="submit" class="rounded-lg bg-gray-600 px-4 py-2 font-medium text-white">Void</button></form>
            </div>
        @endif
    </div>
</div>
@endsection
