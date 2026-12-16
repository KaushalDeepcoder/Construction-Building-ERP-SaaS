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
        <input type="text" name="reference_no" value="{{ old('reference_no', $purchase->reference_no ?? ('PO-' . strtoupper(\Illuminate\Support\Str::random(6)))) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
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
                    <option value="{{ $code }}" data-rate="{{ (float) ($cc->exchange_rate ?: 1.0) }}" @selected($selectedCurrency === $code)>
                        {{ $code }} ({{ $cc->currency?->symbol ?? $code }})
                    </option>
                @endif
            @empty
                <option value="{{ $defaultCurrencyCode }}" data-rate="1">{{ $defaultCurrencyCode }}</option>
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
                    <th class="px-3 py-2">Product *</th>
                    <th class="px-3 py-2">Category</th>
                    <th class="px-3 py-2">Unit</th>
                    <th class="px-3 py-2 w-28">Qty *</th>
                    <th class="px-3 py-2 w-32">Cost *</th>
                    <th class="px-3 py-2 w-32 text-right">Total</th>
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

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <div>
        <label class="mb-1 block text-sm font-medium">Other Charges</label>
        <input type="number" step="0.01" min="0" name="other_charges" id="purchase-other-charges" value="{{ old('other_charges', $purchase->other_charges ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Other Charges Note</label>
        <input type="text" name="other_charges_note" value="{{ old('other_charges_note', $purchase->other_charges_note ?? '') }}" placeholder="Freight, handling, etc." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">VAT %</label>
        <input type="number" step="0.01" min="0" max="100" name="vat_percent" id="purchase-vat" value="{{ old('vat_percent', $purchase->vat_percent ?? $defaultVatPercent ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
</div>

@if (! $purchase)
    @php
        $payStatus = old('payment_status', 'unpaid');
        $payMethod = old('payment_method', 'bank_transfer');
    @endphp
    <div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-sm font-semibold">Supplier Payment</h3>
            <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-900">
                @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $val => $lbl)
                    <label class="cursor-pointer rounded-md px-3 py-1 text-xs font-medium transition payment-status-pill {{ $payStatus === $val ? 'bg-brand-500 text-white' : 'text-gray-600 dark:text-gray-300' }}">
                        <input type="radio" name="payment_status" value="{{ $val }}" class="hidden payment-status-radio" @checked($payStatus === $val) />
                        {{ $lbl }}
                    </label>
                @endforeach
            </div>
        </div>

        <p id="payment-unpaid-note" class="text-xs text-gray-500 {{ $payStatus === 'unpaid' ? '' : 'hidden' }}">
            No supplier payment will be created with this purchase.
        </p>

        <div id="payment-fields-wrap" class="grid grid-cols-1 gap-4 sm:grid-cols-4 {{ $payStatus === 'unpaid' ? 'hidden' : '' }}">
            <div>
                <label class="mb-1 block text-sm font-medium">Pay Now ({{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
                <input type="number" step="0.01" min="0" name="payment_amount" id="payment-amount" value="{{ old('payment_amount', '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Method <span class="text-error-500">*</span></label>
                <select name="payment_method" id="payment-method" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="bank_transfer" @selected($payMethod === 'bank_transfer')>Bank Transfer</option>
                    <option value="cash" @selected($payMethod === 'cash')>Cash</option>
                    <option value="cheque" @selected($payMethod === 'cheque')>Cheque</option>
                    <option value="upi" @selected($payMethod === 'upi')>UPI / Mobile</option>
                </select>
            </div>
            <div id="payment-bank-wrap">
                <label class="mb-1 block text-sm font-medium">Bank Account <span class="text-error-500">*</span></label>
                <select name="bank_account_id" id="payment-bank-account" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Account</option>
                    @foreach ($bankAccounts ?? [] as $ba)
                        <option value="{{ $ba->id }}" @selected((string) old('bank_account_id', (isset($bankAccounts) && $bankAccounts->count() === 1) ? $bankAccounts->first()->id : '') === (string) $ba->id)>
                            {{ $ba->bank_name }} ({{ $ba->account_number }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Payment Reference</label>
                <input type="text" name="payment_reference" value="{{ old('payment_reference', '') }}" placeholder="Cheque / UTR / Ref #" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>
    </div>
@endif

<div class="flex flex-col gap-3 rounded-xl bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-white/[0.03]">
    <div class="space-y-1 text-sm">
        <div>Subtotal: <strong id="purchase-subtotal">0.00</strong> <span class="purchase-curr-label">{{ $selectedCurrency }}</span></div>
        <div>Grand Total: <strong id="purchase-grand-total" class="text-base text-brand-600">0.00</strong> <span class="purchase-curr-label">{{ $selectedCurrency }}</span></div>
        <div id="purchase-base-wrap" class="text-xs text-gray-500 hidden">Base Equivalent: <strong id="purchase-base-total">0.00</strong> {{ $defaultCurrencyCode }}</div>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('company.purchases.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Record Purchase' }}</button>
    </div>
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
        let subtotal = 0;
        body.querySelectorAll('.purchase-item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
            const price = parseFloat(row.querySelector('.item-price')?.value || 0);
            const line = qty * price;
            subtotal += line;
            row.querySelector('.item-line-total').textContent = line.toFixed(2);
        });
        const other = parseFloat(otherInput?.value || 0);
        const vat = parseFloat(vatInput?.value || 0);
        const total = subtotal + other + ((subtotal + other) * (vat / 100));
        const curr = currSelect.value || defaultCurrency;
        const rate = curr === defaultCurrency ? 1 : parseFloat(rateInput.value || 1);

        document.getElementById('purchase-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('purchase-grand-total').textContent = total.toFixed(2);
        document.querySelectorAll('.purchase-curr-label').forEach(el => el.textContent = curr);

        const baseWrap = document.getElementById('purchase-base-wrap');
        const rateWrap = document.getElementById('purchase-rate-wrap');
        const defaultTotal = total * rate;
        if (curr !== defaultCurrency) {
            if (rateWrap) rateWrap.classList.remove('hidden');
            baseWrap.classList.remove('hidden');
            document.getElementById('purchase-base-total').textContent = defaultTotal.toFixed(2);
        } else {
            if (rateWrap) rateWrap.classList.add('hidden');
            baseWrap.classList.add('hidden');
        }

        const checkedStatus = document.querySelector('.payment-status-radio:checked')?.value;
        const payAmountInput = document.getElementById('payment-amount');
        if (checkedStatus === 'paid' && payAmountInput) {
            payAmountInput.value = defaultTotal.toFixed(2);
        }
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
        } else {
            unpaidNote.classList.add('hidden');
            fieldsWrap.classList.remove('hidden');
            if (payAmountInput) {
                payAmountInput.readOnly = (status === 'paid');
            }
            if (methodSelect && bankWrap) {
                bankWrap.classList.toggle('hidden', methodSelect.value === 'cash');
            }
            recalc();
        }
    }

    document.querySelectorAll('.payment-status-radio').forEach(radio => {
        radio.addEventListener('change', syncPaymentUi);
    });
    document.getElementById('payment-method')?.addEventListener('change', syncPaymentUi);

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
