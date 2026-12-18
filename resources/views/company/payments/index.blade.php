@extends('layouts.app')

@section('content')
@php
    $pageTitle = $partyType === 'customer' ? 'Customer Payments' : ($partyType === 'supplier' ? 'Supplier Payments' : 'Payments');
    $createRoute = $partyType === 'supplier' ? route('company.supplier-payments.create') : route('company.customer-payments.create');
    $indexRoute = $partyType === 'customer'
        ? route('company.customer-payments.index')
        : ($partyType === 'supplier' ? route('company.supplier-payments.index') : route('company.payments.index'));
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $pageTitle }}</h1>
            <p class="text-sm text-gray-500">Draft → confirm. Confirmed payments settle invoices/bills, update bank/cash, and post journals.</p>
        </div>
        <div class="flex items-center gap-2">
            @if (! $partyType)
                <a href="{{ route('company.customer-payments.create') }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Customer Payment</a>
                <a href="{{ route('company.supplier-payments.create') }}" class="rounded-lg border border-brand-500 px-4 py-2 text-sm font-medium text-brand-600 hover:bg-brand-50">+ Supplier Payment</a>
            @else
                <a href="{{ $createRoute }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add {{ $partyType === 'customer' ? 'Customer' : 'Supplier' }} Payment</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    @php
        $payActiveCount = collect(['date_from', 'date_to', 'status'])->filter(fn ($k) => filled(request($k)))->count();
    @endphp
    <x-erp.filter-toolbar :action="$indexRoute" searchPlaceholder="Search number, party, notes..." :resetUrl="$indexRoute" :hasAdvanced="true" :activeCount="$payActiveCount">
        @if ($partyType === 'customer')
            <select name="customer_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Customers</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        @elseif ($partyType === 'supplier')
            <select name="supplier_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Suppliers</option>
                @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected((string) request('supplier_id') === (string) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        @else
            <select name="kind" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Types</option>
                <option value="customer_receipt" @selected(request('kind') === 'customer_receipt')>Customer Receipt</option>
                <option value="supplier_payment" @selected(request('kind') === 'supplier_payment')>Supplier Payment</option>
            </select>
        @endif

        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Status</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
            <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
        </select>

        <x-slot:advanced>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </x-slot:advanced>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Number</th>
                    <th class="px-5 py-3">{{ $partyType === 'customer' ? 'Customer' : ($partyType === 'supplier' ? 'Supplier' : 'Party') }}</th>
                    <th class="px-5 py-3">Document</th>
                    <th class="px-5 py-3">Method</th>
                    <th class="px-5 py-3">Amount</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($payments as $pay)
                    @php
                        $docLabel = $pay->order?->order_number
                            ?? $pay->salesInvoice?->number
                            ?? $pay->purchase?->reference_no
                            ?? '-';
                        $isInflow = $pay->kind === \App\Models\FinancePayment::KIND_CUSTOMER_RECEIPT;
                    @endphp
                    <tr>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($pay->payment_date) }}</td>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.payments.show', $pay) }}" class="text-brand-600 hover:underline">{{ $pay->number }}</a>
                        </td>
                        <td class="px-5 py-3">
                            {{ $isInflow ? ($pay->customer?->name ?? '-') : ($pay->supplier?->name ?? '-') }}
                            @if (! $partyType)
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $isInflow ? 'customer' : 'supplier' }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $docLabel }}</td>
                        <td class="px-5 py-3 capitalize">
                            {{ str_replace('_', ' ', $pay->method) }}
                            <div class="text-[11px] text-gray-500">{{ $pay->bankAccount?->bank_name ?? ($pay->cashInHand?->user?->name ? 'Cash: '.$pay->cashInHand->user->name : '') }}</div>
                        </td>
                        <td class="px-5 py-3 font-medium {{ $isInflow ? 'text-success-600' : 'text-error-600' }}">
                            {{ \App\Support\Money::format($pay->amount, $defaultCurrencyCode) }}
                            @if ($pay->settledAmount() > (float) $pay->amount + 0.009)
                                <div class="text-[11px] font-normal text-gray-500">Settle {{ \App\Support\Money::format($pay->settledAmount(), $defaultCurrencyCode) }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <span @class([
                                'rounded px-2 py-0.5 text-[11px] font-semibold uppercase',
                                'bg-amber-50 text-amber-700' => $pay->status === 'draft',
                                'bg-success-50 text-success-700' => $pay->status === 'confirmed',
                            ])>{{ $pay->status }}</span>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :viewUrl="route('company.payments.show', $pay)"
                                :confirmUrl="$pay->status === 'draft' ? route('company.payments.confirm', $pay) : null"
                                confirmTitle="Confirm Payment"
                                :deleteUrl="$pay->status === 'draft' ? route('company.payments.destroy', $pay) : null"
                                :deleteConfirm="'Delete draft payment ' . $pay->number . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-8 text-center text-gray-500">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payments->links() }}</div>
</div>
@endsection
