@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Invoices</h1>
            <p class="text-sm text-gray-500">Manage customer invoices, drafts, and confirmations.</p>
        </div>
        <a href="{{ route('company.invoices.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Invoice</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.invoices.index')" searchPlaceholder="Search invoice #, customer, order #..." :resetUrl="route('company.invoices.index')">
        <select name="customer_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Customers</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Statuses</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
            <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Invoice #</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Order #</th>
                    <th class="px-4 py-3 font-medium">Customer</th>
                    <th class="px-4 py-3 font-medium">VAT</th>
                    <th class="px-4 py-3 font-medium">Grand Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('company.invoices.show', $invoice) }}" class="text-brand-600 hover:underline">{{ $invoice->number }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($invoice->invoice_date) }}</td>
                        <td class="px-4 py-3">
                            @if ($invoice->order)
                                <a href="{{ route('company.orders.show', $invoice->order) }}" class="text-xs text-brand-600 hover:underline">{{ $invoice->order->order_number }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $invoice->customer?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ \App\Support\Money::format($invoice->total_vat, $defaultCurrencyCode) }}</td>
                        <td class="px-4 py-3 font-medium">{{ \App\Support\Money::format($invoice->grand_total, $defaultCurrencyCode) }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $invoice->status === 'confirmed' ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :confirmUrl="$invoice->status !== 'confirmed' ? route('company.invoices.confirm', $invoice) : null"
                                confirmTitle="Confirm Invoice"
                                :viewUrl="route('company.invoices.show', $invoice)"
                                :editUrl="$invoice->status !== 'confirmed' ? route('company.invoices.edit', $invoice) : null"
                                :deleteUrl="$invoice->status !== 'confirmed' ? route('company.invoices.destroy', $invoice) : null"
                                :deleteConfirm="'Delete invoice ' . $invoice->number . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
@endsection
