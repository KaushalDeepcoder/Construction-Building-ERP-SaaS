@extends('layouts.app')

@section('content')
@php
    $isCustomer = $partyType === 'customer';
    $backUrl = $isCustomer ? route('company.customer-payments.index') : route('company.supplier-payments.index');
    $selectedMethod = old('payment_method', 'bank_transfer');
@endphp
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Add {{ $isCustomer ? 'Customer' : 'Supplier' }} Payment</h1>
        <a href="{{ $backUrl }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.payments.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="hidden" name="party_type" value="{{ $partyType }}" />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">{{ $isCustomer ? 'Customer' : 'Supplier' }} <span class="text-error-500">*</span></label>
                @if ($isCustomer)
                    <select name="customer_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) old('customer_id', $customers->count() === 1 ? $customers->first()->id : '') === (string) $c->id)>
                                {{ $c->name }} (Bal: {{ \App\Support\Money::format($c->current_balance, $defaultCurrencyCode) }})
                            </option>
                        @endforeach
                    </select>
                @else
                    <select name="supplier_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Supplier</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected((string) old('supplier_id', $suppliers->count() === 1 ? $suppliers->first()->id : '') === (string) $s->id)>
                                {{ $s->name }} (Bal: {{ \App\Support\Money::format($s->current_balance, $defaultCurrencyCode) }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Payment Date <span class="text-error-500">*</span></label>
                <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Method <span class="text-error-500">*</span></label>
                <select name="payment_method" id="pay-method" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="bank_transfer" @selected($selectedMethod === 'bank_transfer')>Bank Transfer</option>
                    <option value="cash" @selected($selectedMethod === 'cash')>Cash</option>
                    <option value="cheque" @selected($selectedMethod === 'cheque')>Cheque</option>
                    <option value="upi" @selected($selectedMethod === 'upi')>UPI / Mobile</option>
                </select>
            </div>
            <div id="pay-bank-wrap" class="{{ $selectedMethod === 'cash' ? 'hidden' : '' }}">
                <label class="mb-1 block text-sm font-medium">Bank Account <span class="text-error-500">*</span></label>
                <select name="bank_account_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Bank Account</option>
                    @foreach ($bankAccounts as $ba)
                        <option value="{{ $ba->id }}" @selected((string) old('bank_account_id', $bankAccounts->count() === 1 ? $bankAccounts->first()->id : '') === (string) $ba->id)>
                            {{ $ba->bank_name }} ({{ $ba->account_number }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Amount ({{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Reference #</label>
                <input type="text" name="reference_no" value="{{ old('reference_no', 'PAY-' . strtoupper(\Illuminate\Support\Str::random(6))) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <textarea name="notes" rows="2" placeholder="Optional notes..." class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ $backUrl }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Record Payment</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const method = document.getElementById('pay-method');
    const bankWrap = document.getElementById('pay-bank-wrap');
    method?.addEventListener('change', () => bankWrap.classList.toggle('hidden', method.value === 'cash'));
});
</script>
@endsection
