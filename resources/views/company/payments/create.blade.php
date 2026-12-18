@extends('layouts.app')

@section('content')
@php
    $isCustomer = $partyType === 'customer';
    $backUrl = $isCustomer ? route('company.customer-payments.index') : route('company.supplier-payments.index');
    $docsUrl = route('company.payments.open-documents');
    $selectedMethod = old('method', 'bank');
@endphp
<div
    class="space-y-6"
    x-data="paymentForm({
        isCustomer: {{ $isCustomer ? 'true' : 'false' }},
        docsUrl: @js($docsUrl),
        initialOrders: @js($openDocs['orders'] ?? []),
        initialInvoices: @js($openDocs['invoices'] ?? []),
        initialPurchases: @js($openDocs['purchases'] ?? []),
        customerId: @js(old('customer_id', $prefillCustomerId)),
        supplierId: @js(old('supplier_id', $prefillSupplierId)),
        documentType: @js(old('document_type', $prefillInvoiceId ? 'sales_invoice' : 'order')),
        orderId: @js(old('order_id', $prefillOrderId)),
        salesInvoiceId: @js(old('sales_invoice_id', $prefillInvoiceId)),
        productPurchaseId: @js(old('product_purchase_id', $prefillBillId)),
        method: @js($selectedMethod),
        amount: @js(old('amount')),
        withholdingVatAmount: @js(old('withholding_vat_amount', 0)),
        withholdingTaxAmount: @js(old('withholding_tax_amount', 0)),
    })"
>
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Add {{ $isCustomer ? 'Customer' : 'Supplier' }} Payment</h1>
            <p class="text-sm text-gray-500">Allocate against {{ $isCustomer ? 'order / sales invoice' : 'purchase bill' }}, then confirm to settle balances.</p>
        </div>
        <a href="{{ $backUrl }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('company.payments.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}" />
        <input type="hidden" name="confirm" id="confirm-flag" value="0" />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">{{ $isCustomer ? 'Customer' : 'Supplier' }} <span class="text-error-500">*</span></label>
                @if ($isCustomer)
                    <select name="customer_id" x-model="customerId" @change="loadDocuments()" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} (Bal: {{ \App\Support\Money::format($c->current_balance, $defaultCurrencyCode) }})</option>
                        @endforeach
                    </select>
                @else
                    <select name="supplier_id" x-model="supplierId" @change="loadDocuments()" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Supplier</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} (Bal: {{ \App\Support\Money::format($s->current_balance, $defaultCurrencyCode) }})</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Payment Date <span class="text-error-500">*</span></label>
                <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>

            @if ($isCustomer)
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Allocate Against <span class="text-error-500">*</span></label>
                    <div class="mb-2 flex gap-4 text-sm">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="document_type" value="order" x-model="documentType" @change="applyOutstanding()" />
                            Order
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="document_type" value="sales_invoice" x-model="documentType" @change="applyOutstanding()" />
                            Sales Invoice
                        </label>
                    </div>
                    <div x-show="documentType === 'order'">
                        <select name="order_id" x-model="orderId" @change="applyOutstanding()" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <option value="">Select Order</option>
                            <template x-for="doc in orders" :key="doc.id">
                                <option :value="doc.id" x-text="doc.label"></option>
                            </template>
                        </select>
                    </div>
                    <div x-show="documentType === 'sales_invoice'" x-cloak>
                        <select name="sales_invoice_id" x-model="salesInvoiceId" @change="applyOutstanding()" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <option value="">Select Sales Invoice</option>
                            <template x-for="doc in invoices" :key="doc.id">
                                <option :value="doc.id" x-text="doc.label"></option>
                            </template>
                        </select>
                    </div>
                    <p class="mt-1 text-xs text-gray-500" x-show="outstanding > 0" x-text="'Outstanding: ' + outstanding.toFixed(2) + ' {{ $defaultCurrencyCode }}'"></p>
                </div>
            @else
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Purchase Bill <span class="text-error-500">*</span></label>
                    <select name="product_purchase_id" x-model="productPurchaseId" @change="applyOutstanding()" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select Purchase Bill</option>
                        <template x-for="doc in purchases" :key="doc.id">
                            <option :value="doc.id" x-text="doc.label"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-gray-500" x-show="outstanding > 0" x-text="'Outstanding: ' + outstanding.toFixed(2) + ' {{ $defaultCurrencyCode }}'"></p>
                </div>
            @endif

            <div>
                <label class="mb-1 block text-sm font-medium">Method <span class="text-error-500">*</span></label>
                <select name="method" x-model="method" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="bank">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                    <option value="phone">Card / Phone</option>
                    <option value="cash">Cash In-Hand</option>
                </select>
            </div>

            <div x-show="!isCash" x-cloak>
                <label class="mb-1 block text-sm font-medium">Bank Account <span class="text-error-500">*</span></label>
                <select name="bank_account_id" :required="!isCash" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Bank Account</option>
                    @foreach ($bankAccounts as $ba)
                        <option value="{{ $ba->id }}" @selected((string) old('bank_account_id', $bankAccounts->count() === 1 ? $bankAccounts->first()->id : '') === (string) $ba->id)>
                            {{ $ba->bank_name }} ({{ $ba->account_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div x-show="isCash" x-cloak>
                <label class="mb-1 block text-sm font-medium">Cash In-Hand <span class="text-error-500">*</span></label>
                <select name="cash_in_hand_id" :required="isCash" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Holder</option>
                    @foreach ($cashHolders as $holder)
                        <option value="{{ $holder->id }}" @selected((string) old('cash_in_hand_id') === (string) $holder->id)>
                            {{ $holder->user?->name ?? 'User #'.$holder->user_id }}
                            @if ($holder->site) — {{ $holder->site->name }} @endif
                            ({{ \App\Support\Money::format($holder->current_balance, $defaultCurrencyCode) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Cash Amount ({{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
                <input type="number" step="0.01" min="0" name="amount" x-model="amount" required placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Reference #</label>
                <input type="text" name="reference" value="{{ old('reference') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Withholding VAT Amount</label>
                <input type="number" step="0.01" min="0" name="withholding_vat_amount" x-model="withholdingVatAmount" value="{{ old('withholding_vat_amount', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                <input type="hidden" name="withholding_vat_rate" value="{{ old('withholding_vat_rate', 0) }}" />
            </div>

            @if ($isCustomer)
                <div>
                    <label class="mb-1 block text-sm font-medium">Withholding Tax Amount</label>
                    <input type="number" step="0.01" min="0" name="withholding_tax_amount" x-model="withholdingTaxAmount" value="{{ old('withholding_tax_amount', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    <input type="hidden" name="withholding_tax_rate" value="{{ old('withholding_tax_rate', 0) }}" />
                </div>
            @endif

            <div class="sm:col-span-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm dark:border-gray-700 dark:bg-white/[0.02]">
                <span class="text-gray-500">Settlement total (cash + withholding):</span>
                <span class="ml-2 font-semibold" x-text="settledAmount.toFixed(2) + ' {{ $defaultCurrencyCode }}'"></span>
                <span class="ml-3 text-xs text-gray-500" x-show="outstanding > 0" x-text="'(max outstanding ' + outstanding.toFixed(2) + ')'"></span>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <textarea name="notes" rows="2" placeholder="Optional notes..." class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ $backUrl }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
            <button type="submit" class="rounded-lg border border-brand-500 px-4 py-2.5 text-sm font-medium text-brand-600 hover:bg-brand-50" @click="document.getElementById('confirm-flag').value = '0'">Save Draft</button>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600" @click="document.getElementById('confirm-flag').value = '1'">Save &amp; Confirm</button>
        </div>
    </form>
</div>

<script>
function paymentForm(cfg) {
    return {
        isCustomer: cfg.isCustomer,
        docsUrl: cfg.docsUrl,
        orders: cfg.initialOrders || [],
        invoices: cfg.initialInvoices || [],
        purchases: cfg.initialPurchases || [],
        customerId: cfg.customerId ? String(cfg.customerId) : '',
        supplierId: cfg.supplierId ? String(cfg.supplierId) : '',
        documentType: cfg.documentType || 'order',
        orderId: cfg.orderId ? String(cfg.orderId) : '',
        salesInvoiceId: cfg.salesInvoiceId ? String(cfg.salesInvoiceId) : '',
        productPurchaseId: cfg.productPurchaseId ? String(cfg.productPurchaseId) : '',
        method: cfg.method || 'bank',
        amount: cfg.amount ?? '',
        withholdingVatAmount: cfg.withholdingVatAmount ?? 0,
        withholdingTaxAmount: cfg.withholdingTaxAmount ?? 0,
        get isCash() {
            return this.method === 'cash' || this.method === 'cash_in_hand';
        },
        get outstanding() {
            if (this.isCustomer) {
                const list = this.documentType === 'order' ? this.orders : this.invoices;
                const id = this.documentType === 'order' ? this.orderId : this.salesInvoiceId;
                const doc = list.find(d => String(d.id) === String(id));
                return doc ? Number(doc.outstanding) : 0;
            }
            const doc = this.purchases.find(d => String(d.id) === String(this.productPurchaseId));
            return doc ? Number(doc.outstanding) : 0;
        },
        get settledAmount() {
            return Math.round((Number(this.amount || 0) + Number(this.withholdingVatAmount || 0) + Number(this.withholdingTaxAmount || 0)) * 100) / 100;
        },
        applyOutstanding() {
            if (this.outstanding > 0 && (!this.amount || Number(this.amount) === 0)) {
                this.amount = this.outstanding.toFixed(2);
            }
        },
        async loadDocuments() {
            this.orders = [];
            this.invoices = [];
            this.purchases = [];
            this.orderId = '';
            this.salesInvoiceId = '';
            this.productPurchaseId = '';
            this.amount = '';
            const params = new URLSearchParams();
            if (this.isCustomer && this.customerId) {
                params.set('customer_id', this.customerId);
            } else if (!this.isCustomer && this.supplierId) {
                params.set('supplier_id', this.supplierId);
            } else {
                return;
            }
            try {
                const res = await fetch(this.docsUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                this.orders = data.orders || [];
                this.invoices = data.invoices || [];
                this.purchases = data.purchases || [];
            } catch (e) {
                console.error(e);
            }
        },
    };
}
</script>
@endsection
