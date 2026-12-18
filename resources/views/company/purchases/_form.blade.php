@php
    $selectedCurrency = strtoupper((string) old('currency', $purchase->currency ?? $defaultCurrencyCode));
    $currencyRates = $enabledCurrencies->mapWithKeys(fn ($cc) => [
        strtoupper((string) $cc->currency?->code) => (float) ($cc->exchange_rate ?: 1.0),
    ])->all();
    $selectedRate = old('exchange_rate', $purchase->exchange_rate ?? ($currencyRates[$selectedCurrency] ?? 1.0));
    $existingItems = old('items');
    if ($existingItems === null) {
        if ($purchase && $purchase->items->isNotEmpty()) {
            $existingItems = $purchase->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->values()->all();
        } else {
            $existingItems = [['product_id' => '', 'quantity' => 1, 'unit_price' => 0]];
        }
    }
    $productMeta = $products->mapWithKeys(function ($prod) {
        $primaryImg = $prod->images->firstWhere('is_primary', true) ?? $prod->images->first();
        return [
            $prod->id => [
                'price' => (float) ($prod->purchase_price ?? 0),
                'category' => $prod->category?->name ?? '-',
                'unit' => $prod->unit?->short_name ?? $prod->unit?->name ?? '-',
                'image' => $primaryImg ? asset('storage/' . $primaryImg->image_path) : '',
            ],
        ];
    })->all();
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
@endif

<div class="rounded-lg border border-brand-200 bg-brand-50/50 px-4 py-2.5 text-xs text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
    Selecting a <strong>Site</strong> automatically converts this Purchase into a linked <strong>Order</strong> for that site (converted to {{ $defaultCurrencyCode }}).
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Supplier <span class="text-error-500">*</span></label>
        <select name="supplier_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Supplier</option>
            @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) old('supplier_id', $purchase->supplier_id ?? ($suppliers->count() === 1 ? $suppliers->first()->id : '')) === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Site <span class="text-error-500">*</span></label>
        <select name="site_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Site</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) old('site_id', $purchase->site_id ?? ($sites->count() === 1 ? $sites->first()->id : '')) === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Invoice No <span class="text-error-500">*</span></label>
        <input type="text" name="reference_no" value="{{ old('reference_no', $purchase->reference_no ?? $nextPurchaseNumber ?? ('PUR-' . now()->format('Ymd') . '-0001')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Purchase Date <span class="text-error-500">*</span></label>
        <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase?->purchase_date?->format('Y-m-d') ?? date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Currency <span class="text-error-500">*</span></label>
        <select name="currency" id="purchase-currency" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            @forelse ($enabledCurrencies as $cc)
                @php $code = strtoupper((string) $cc->currency?->code); @endphp
                @if ($code)
                    <option value="{{ $code }}" data-rate="{{ (float) ($cc->exchange_rate ?: 1.0) }}" data-symbol="{{ $cc->currency?->symbol ?? $code }}" @selected($selectedCurrency === $code)>
                        {{ $code }} ({{ $cc->currency?->symbol ?? $code }})
                    </option>
                @endif
            @empty
                <option value="{{ $defaultCurrencyCode }}" data-rate="1" data-symbol="{{ $defaultCurrencyCode }}">{{ $defaultCurrencyCode }}</option>
            @endforelse
        </select>
    </div>
    <div id="purchase-rate-wrap" class="{{ $selectedCurrency === strtoupper($defaultCurrencyCode) ? 'hidden' : '' }}">
        <label class="mb-1 block text-sm font-medium">Rate (to {{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" id="purchase-rate" value="{{ $selectedRate }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div class="sm:col-span-3">
        <label class="mb-1 block text-sm font-medium">Notes</label>
        <textarea name="notes" rows="2" placeholder="Optional notes..." class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes', $purchase->notes ?? '') }}</textarea>
    </div>
</div>

<div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold">Purchase Items</h3>
        <button type="button" id="add-purchase-item" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50">+ Add Item</button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-left text-sm" id="purchase-items-table">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-3 py-2 w-16">Image</th>
                    <th class="px-3 py-2 min-w-[280px]">Product *</th>
                    <th class="px-3 py-2 min-w-[120px]">Category</th>
                    <th class="px-3 py-2 min-w-[80px]">Unit</th>
                    <th class="px-3 py-2 w-28">Qty *</th>
                    <th class="px-3 py-2 w-32">Cost (<span class="purchase-curr-symbol">{{ $selectedCurrency }}</span>) *</th>
                    <th class="px-3 py-2 w-32 text-right">Total (<span class="purchase-curr-symbol">{{ $selectedCurrency }}</span>)</th>
                    <th class="px-3 py-2 w-20 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="purchase-items-body">
                @foreach ($existingItems as $idx => $item)
                    @php
                        $pid = (int) ($item['product_id'] ?? 0);
                        $meta = $productMeta[$pid] ?? ['category' => '-', 'unit' => '-', 'image' => ''];
                    @endphp
                    <tr class="purchase-item-row">
                        <td class="px-3 py-2">
                            <div class="item-img-wrap flex h-9 w-9 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 text-xs text-gray-400 dark:border-gray-700 dark:bg-gray-900">
                                @if (! empty($meta['image']))
                                    <img src="{{ $meta['image'] }}" alt="" class="h-full w-full object-cover" />
                                @else
                                    -
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <select name="items[{{ $idx }}][product_id]" required class="item-product h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                                <option value="">Select Product</option>
                                @foreach ($products as $prod)
                                    @php $pm = $productMeta[$prod->id] ?? []; @endphp
                                    <option
                                        value="{{ $prod->id }}"
                                        data-price="{{ $pm['price'] ?? 0 }}"
                                        data-category="{{ $pm['category'] ?? '-' }}"
                                        data-unit="{{ $pm['unit'] ?? '-' }}"
                                        data-image="{{ $pm['image'] ?? '' }}"
                                        @selected((string) ($item['product_id'] ?? '') === (string) $prod->id)
                                    >
                                        {{ $prod->sku }} - {{ $prod->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-300 item-category">{{ $meta['category'] }}</td>
                        <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-300 item-unit">{{ $meta['unit'] }}</td>
                        <td class="px-3 py-2">
                            <input type="number" step="0.001" min="0.001" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required class="item-qty h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? 0 }}" required class="item-price h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                        </td>
                        <td class="px-3 py-2 text-right font-medium item-line-total">0.00</td>
                        <td class="px-3 py-2 text-right">
                            <button type="button" class="remove-item text-xs text-error-500 hover:underline">Remove</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@php
    $payStatus = old('payment_status', 'unpaid');
    $payMethod = old('payment_method', 'bank_transfer');
@endphp

<div class="grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 lg:grid-cols-12 dark:border-gray-800">
    {{-- Left Card: Other Charges & Supplier Payment --}}
    <div class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-xs lg:col-span-7 dark:border-gray-800 dark:bg-white/[0.02]">
        <div class="space-y-3">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Other charges</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Amount (<span class="purchase-curr-label">{{ $selectedCurrency }}</span>)</label>
                    <input type="number" step="0.01" min="0" name="other_charges" id="purchase-other-charges" value="{{ old('other_charges', $purchase->other_charges ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-5">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Note</label>
                    <input type="text" name="other_charges_note" value="{{ old('other_charges_note', $purchase->other_charges_note ?? '') }}" placeholder="Transport, packing, etc." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">VAT %</label>
                    <input type="number" step="0.01" min="0" max="100" name="vat_percent" id="purchase-vat" value="{{ old('vat_percent', $purchase->vat_percent ?? $defaultVatPercent ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
            </div>
        </div>

        @if (! $purchase)
            <div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Supplier payment</h3>
                <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-900">
                    @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $val => $lbl)
                        <label class="cursor-pointer rounded-md px-3.5 py-1.5 text-xs font-medium transition payment-status-pill {{ $payStatus === $val ? 'bg-brand-500 text-white' : 'text-gray-600 dark:text-gray-300' }}">
                            <input type="radio" name="payment_status" value="{{ $val }}" class="hidden payment-status-radio" @checked($payStatus === $val) />
                            {{ $lbl }}
                        </label>
                    @endforeach
                </div>

                <p id="payment-unpaid-note" class="text-xs text-gray-500 {{ $payStatus === 'unpaid' ? '' : 'hidden' }}">
                    No supplier payment will be created with this purchase.
                </p>

                <div id="payment-fields-wrap" class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $payStatus === 'unpaid' ? 'hidden' : '' }}">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Pay now (<span class="purchase-curr-label">{{ $selectedCurrency }}</span>) <span class="text-error-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="payment_amount" id="payment-amount" value="{{ old('payment_amount', '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Method <span class="text-error-500">*</span></label>
                        <select name="payment_method" id="payment-method" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <option value="bank_transfer" @selected($payMethod === 'bank_transfer')>Bank Transfer</option>
                            <option value="cash" @selected($payMethod === 'cash')>Cash</option>
                            <option value="cheque" @selected($payMethod === 'cheque')>Cheque</option>
                            <option value="upi" @selected($payMethod === 'upi')>UPI / Mobile</option>
                        </select>
                    </div>
                    <div id="payment-bank-wrap">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Account <span class="text-error-500">*</span></label>
                        <select name="bank_account_id" id="payment-bank-account" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <option value="">Select account</option>
                            @foreach ($bankAccounts ?? [] as $ba)
                                <option value="{{ $ba->id }}" @selected((string) old('bank_account_id', (isset($bankAccounts) && $bankAccounts->count() === 1) ? $bankAccounts->first()->id : '') === (string) $ba->id)>
                                    {{ $ba->bank_name }} ({{ $ba->account_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="payment-cash-wrap" class="{{ $payMethod === 'cash' ? '' : 'hidden' }}">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Cash in-hand holder <span class="text-error-500">*</span></label>
                        <select name="cash_in_hand_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <option value="">Select holder</option>
                            @foreach ($cashInHandHolders ?? [] as $holder)
                                <option value="{{ $holder->id }}" @selected((string) old('cash_in_hand_id') === (string) $holder->id)>
                                    {{ $holder->user?->name ?? 'User #'.$holder->user_id }} — {{ $holder->site?->name ?? 'No site' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">The holder must belong to the purchase site.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Reference</label>
                        <input type="text" name="payment_reference" value="{{ old('payment_reference', '') }}" placeholder="Cheque / UTR no." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Right Card: Price Summary --}}
    <div class="flex flex-col justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-xs lg:col-span-5 dark:border-gray-800 dark:bg-white/[0.02]">
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Price Summary</h3>
                @if (! $purchase)
                    <span id="price-summary-badge" class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold bg-error-50 text-error-600">Unpaid</span>
                @endif
            </div>

            <div class="space-y-2.5 text-sm">
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>Subtotal</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="purchase-subtotal">0.00</span>
                </div>
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>Other charges</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="purchase-other-total">0.00</span>
                </div>
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>VAT (<span id="purchase-vat-pct">0</span>%)</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="purchase-tax-total">0.00</span>
                </div>

                <div class="flex items-center justify-between border-t border-gray-200 pt-3 text-base font-semibold dark:border-gray-800">
                    <span class="text-gray-900 dark:text-white">Grand Total (<span class="purchase-curr-label">{{ $selectedCurrency }}</span>)</span>
                    <span class="text-brand-600" id="purchase-grand-total">0.00</span>
                </div>

                @if (! $purchase)
                    <div id="price-summary-payment-rows" class="space-y-2 pt-1 hidden">
                        <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                            <span>Paying now (<span class="purchase-curr-label">{{ $selectedCurrency }}</span>)</span>
                            <span class="font-medium text-gray-900 dark:text-white" id="pay-summary-now">0.00</span>
                        </div>
                        <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                            <span>Remaining Outstanding (<span class="purchase-curr-label">{{ $selectedCurrency }}</span>)</span>
                            <span class="font-semibold text-error-600" id="pay-summary-outstanding">0.00</span>
                        </div>
                    </div>
                @endif

                <div id="purchase-base-wrap" class="flex items-center justify-between pt-1 text-xs text-gray-500 hidden">
                    <span>Base Equivalent ({{ $defaultCurrencyCode }})</span>
                    <strong id="purchase-base-total">0.00</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="flex items-center justify-end gap-3 pt-1">
    <a href="{{ route('company.purchases.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
    <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? '+ Add Purchase' }}</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultCurrency = @json($defaultCurrencyCode);
    const body = document.getElementById('purchase-items-body');
    const addBtn = document.getElementById('add-purchase-item');
    const currSelect = document.getElementById('purchase-currency');
    const rateInput = document.getElementById('purchase-rate');
    const otherInput = document.getElementById('purchase-other-charges');
    const vatInput = document.getElementById('purchase-vat');
    let nextIndex = body.querySelectorAll('.purchase-item-row').length;

    function recalc() {
        const currOpt = currSelect.options[currSelect.selectedIndex];
        const curr = currSelect.value || defaultCurrency;
        const symbol = currOpt?.dataset?.symbol || curr;

        let subtotal = 0;
        body.querySelectorAll('.purchase-item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
            const price = parseFloat(row.querySelector('.item-price')?.value || 0);
            const line = qty * price;
            subtotal += line;
            row.querySelector('.item-line-total').textContent = `${symbol} ${line.toFixed(2)}`;
        });
        const other = parseFloat(otherInput?.value || 0);
        const vat = parseFloat(vatInput?.value || 0);
        const taxAmount = subtotal * (vat / 100);
        const total = subtotal + other + taxAmount;
        const rate = curr === defaultCurrency ? 1 : parseFloat(rateInput.value || 1);

        function fmtMoney(n) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        document.getElementById('purchase-subtotal').textContent = fmtMoney(subtotal);
        document.getElementById('purchase-other-total').textContent = fmtMoney(other);
        document.getElementById('purchase-vat-pct').textContent = Number(vat.toFixed(2));
        document.getElementById('purchase-tax-total').textContent = fmtMoney(taxAmount);
        document.getElementById('purchase-grand-total').textContent = fmtMoney(total);
        document.querySelectorAll('.purchase-curr-label').forEach(el => el.textContent = curr);
        document.querySelectorAll('.purchase-curr-symbol').forEach(el => el.textContent = symbol);

        const baseWrap = document.getElementById('purchase-base-wrap');
        const rateWrap = document.getElementById('purchase-rate-wrap');
        const defaultTotal = total * rate;
        if (curr !== defaultCurrency) {
            if (rateWrap) rateWrap.classList.remove('hidden');
            baseWrap.classList.remove('hidden');
            document.getElementById('purchase-base-total').textContent = fmtMoney(defaultTotal);
        } else {
            if (rateWrap) rateWrap.classList.add('hidden');
            baseWrap.classList.add('hidden');
        }

        const checkedStatus = document.querySelector('.payment-status-radio:checked')?.value || 'unpaid';
        const payAmountInput = document.getElementById('payment-amount');
        if (checkedStatus === 'paid' && payAmountInput) {
            payAmountInput.value = total.toFixed(2);
        }
        const payingNow = checkedStatus === 'paid'
            ? total
            : (checkedStatus === 'partial' ? Math.min(total, Math.max(0, parseFloat(payAmountInput?.value || 0))) : 0);
        const outstanding = Math.max(0, total - payingNow);

        const payRows = document.getElementById('price-summary-payment-rows');
        if (payRows) {
            payRows.classList.toggle('hidden', checkedStatus === 'unpaid');
        }
        const badge = document.getElementById('price-summary-badge');
        if (badge) {
            badge.textContent = checkedStatus.charAt(0).toUpperCase() + checkedStatus.slice(1);
            badge.className = 'inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold ' + (
                checkedStatus === 'paid'
                    ? 'bg-success-50 text-success-700'
                    : (checkedStatus === 'partial' ? 'bg-warning-50 text-warning-700' : 'bg-error-50 text-error-600')
            );
        }

        const payNowEl = document.getElementById('pay-summary-now');
        const outEl = document.getElementById('pay-summary-outstanding');
        if (payNowEl) payNowEl.textContent = fmtMoney(payingNow);
        if (outEl) outEl.textContent = fmtMoney(outstanding);
    }

    function syncPaymentUi() {
        const status = document.querySelector('.payment-status-radio:checked')?.value || 'unpaid';
        const unpaidNote = document.getElementById('payment-unpaid-note');
        const fieldsWrap = document.getElementById('payment-fields-wrap');
        const payAmountInput = document.getElementById('payment-amount');
        const methodSelect = document.getElementById('payment-method');
        const bankWrap = document.getElementById('payment-bank-wrap');

        document.querySelectorAll('.payment-status-pill').forEach(pill => {
            const r = pill.querySelector('.payment-status-radio');
            if (r && r.checked) {
                pill.classList.add('bg-brand-500', 'text-white');
                pill.classList.remove('text-gray-600', 'dark:text-gray-300');
            } else {
                pill.classList.remove('bg-brand-500', 'text-white');
                pill.classList.add('text-gray-600', 'dark:text-gray-300');
            }
        });

        if (!fieldsWrap || !unpaidNote) return;

        if (status === 'unpaid') {
            unpaidNote.classList.remove('hidden');
            fieldsWrap.classList.add('hidden');
            recalc();
        } else {
            unpaidNote.classList.add('hidden');
            fieldsWrap.classList.remove('hidden');
            if (payAmountInput) {
                payAmountInput.readOnly = (status === 'paid');
            }
            if (methodSelect && bankWrap) {
                bankWrap.classList.toggle('hidden', methodSelect.value === 'cash');
            }
            const cashWrap = document.getElementById('payment-cash-wrap');
            if (methodSelect && cashWrap) {
                cashWrap.classList.toggle('hidden', methodSelect.value !== 'cash');
            }
            recalc();
        }
    }

    document.querySelectorAll('.payment-status-radio').forEach(radio => {
        radio.addEventListener('change', syncPaymentUi);
    });
    document.getElementById('payment-method')?.addEventListener('change', syncPaymentUi);
    document.getElementById('payment-amount')?.addEventListener('input', recalc);

    function autoSelectSingleOptions(scope) {
        scope.querySelectorAll('select[required]').forEach(sel => {
            const nonEmpty = Array.from(sel.options).filter(o => o.value !== '');
            if (nonEmpty.length === 1 && sel.value === '') {
                sel.value = nonEmpty[0].value;
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    currSelect.addEventListener('change', function () {
        const opt = currSelect.options[currSelect.selectedIndex];
        const rate = opt?.dataset?.rate || '1';
        rateInput.value = currSelect.value === defaultCurrency ? '1' : rate;
        recalc();
    });

    rateInput.addEventListener('input', recalc);
    otherInput.addEventListener('input', recalc);
    vatInput.addEventListener('input', recalc);

    body.addEventListener('change', function (e) {
        if (e.target.classList.contains('item-product')) {
            const opt = e.target.options[e.target.selectedIndex];
            const row = e.target.closest('.purchase-item-row');
            const priceInput = row.querySelector('.item-price');
            const catEl = row.querySelector('.item-category');
            const unitEl = row.querySelector('.item-unit');
            const imgWrap = row.querySelector('.item-img-wrap');

            if (opt?.dataset?.price && parseFloat(priceInput.value || 0) === 0) {
                priceInput.value = opt.dataset.price;
            }
            if (catEl) catEl.textContent = opt?.dataset?.category || '-';
            if (unitEl) unitEl.textContent = opt?.dataset?.unit || '-';
            if (imgWrap) {
                const imgUrl = opt?.dataset?.image || '';
                imgWrap.innerHTML = imgUrl
                    ? `<img src="${imgUrl}" alt="" class="h-full w-full object-cover" />`
                    : '-';
            }
            recalc();
        }
    });

    body.addEventListener('input', function (e) {
        if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
            recalc();
        }
    });

    body.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-item') && body.querySelectorAll('.purchase-item-row').length > 1) {
            e.target.closest('.purchase-item-row').remove();
            recalc();
        }
    });

    addBtn.addEventListener('click', function () {
        const firstRow = body.querySelector('.purchase-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelectorAll('select, input').forEach(el => {
            if (el.name) {
                el.name = el.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
            }
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else if (el.classList.contains('item-qty')) el.value = '1';
            else el.value = '0';
        });
        clone.querySelector('.item-category').textContent = '-';
        clone.querySelector('.item-unit').textContent = '-';
        clone.querySelector('.item-img-wrap').innerHTML = '-';
        clone.querySelector('.item-line-total').textContent = '0.00';
        body.appendChild(clone);
        nextIndex++;
        autoSelectSingleOptions(clone);
        recalc();
    });

    autoSelectSingleOptions(document);
    syncPaymentUi();
    recalc();
});
</script>
