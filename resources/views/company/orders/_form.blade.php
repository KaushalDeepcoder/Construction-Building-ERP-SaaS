@php
    $selectedCurrency = strtoupper((string) old('currency', $order->currency ?? $defaultCurrencyCode));
    $selectedRate = old('exchange_rate', $order->exchange_rate ?? ($enabledCurrencies->first(fn ($cc) => strtoupper((string) $cc->currency?->code) === $selectedCurrency)?->exchange_rate ?? 1.0));
    $existingItems = old('items');
    if ($existingItems === null) {
        if ($order && $order->items->isNotEmpty()) {
            $existingItems = $order->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'warehouse_id' => $item->warehouse_id,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->values()->all();
        } else {
            $existingItems = [['product_id' => '', 'warehouse_id' => '', 'quantity' => 1, 'unit_price' => 0]];
        }
    }
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Site <span class="text-error-500">*</span></label>
        <select name="site_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Site</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) old('site_id', $order->site_id ?? '') === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Customer</label>
        <select name="customer_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Optional</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected((string) old('customer_id', $order->customer_id ?? '') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Expected Delivery Date</label>
        <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $order?->expected_delivery_date?->format('Y-m-d') ?? date('Y-m-d')) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Priority</label>
        <select name="priority" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $lbl)
                <option value="{{ $val }}" @selected(old('priority', $order->priority ?? 'normal') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Currency <span class="text-error-500">*</span></label>
        <select name="currency" id="order-currency" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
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
    <div id="order-rate-wrap" class="{{ $selectedCurrency === strtoupper($defaultCurrencyCode) ? 'hidden' : '' }}">
        <label class="mb-1 block text-sm font-medium">Rate (to {{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" id="order-rate" value="{{ $selectedRate }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
</div>

<div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold">Order Items</h3>
        <button type="button" id="add-order-item" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50">+ Add Item</button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-3 py-2">Product *</th>
                    <th class="px-3 py-2 w-28">Qty *</th>
                    <th class="px-3 py-2 w-32">Unit Price *</th>
                    <th class="px-3 py-2 w-32 text-right">Line Total</th>
                    <th class="px-3 py-2 w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="order-items-body">
                @foreach ($existingItems as $idx => $item)
                    <tr class="order-item-row">
                        <td class="px-3 py-2">
                            <select name="items[{{ $idx }}][product_id]" required class="item-product h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                                <option value="">Select Product</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}" data-price="{{ (float) ($prod->selling_price ?? 0) }}" @selected((string) ($item['product_id'] ?? '') === (string) $prod->id)>
                                        {{ $prod->sku }} - {{ $prod->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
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
        <input type="number" step="0.01" min="0" name="other_charges" id="order-other-charges" value="{{ old('other_charges', $order->other_charges ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Other Charges Note</label>
        <input type="text" name="other_charges_note" value="{{ old('other_charges_note', $order->other_charges_note ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">VAT %</label>
        <input type="number" step="0.01" min="0" max="100" name="vat_percent" id="order-vat" value="{{ old('vat_percent', $order->vat_percent ?? $defaultVatPercent ?? 15) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
</div>

<div>
    <label class="mb-1 block text-sm font-medium">Note</label>
    <textarea name="note" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('note', $order->note ?? '') }}</textarea>
</div>

<div class="flex flex-col gap-3 rounded-xl bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-white/[0.03]">
    <div class="space-y-1 text-sm">
        <div>Subtotal: <strong id="order-subtotal">0.00</strong> <span class="order-curr-label">{{ $selectedCurrency }}</span></div>
        <div>Grand Total: <strong id="order-grand-total" class="text-base text-brand-600">0.00</strong> <span class="order-curr-label">{{ $selectedCurrency }}</span></div>
        <div id="order-base-wrap" class="text-xs text-gray-500 hidden">Base Equivalent: <strong id="order-base-total">0.00</strong> {{ $defaultCurrencyCode }}</div>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('company.orders.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Create Order' }}</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultCurrency = @json($defaultCurrencyCode);
    const body = document.getElementById('order-items-body');
    const addBtn = document.getElementById('add-order-item');
    const currSelect = document.getElementById('order-currency');
    const rateInput = document.getElementById('order-rate');
    const otherInput = document.getElementById('order-other-charges');
    const vatInput = document.getElementById('order-vat');
    let nextIndex = body.querySelectorAll('.order-item-row').length;

    function recalc() {
        let subtotal = 0;
        body.querySelectorAll('.order-item-row').forEach(row => {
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

        document.getElementById('order-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('order-grand-total').textContent = total.toFixed(2);
        document.querySelectorAll('.order-curr-label').forEach(el => el.textContent = curr);

        const baseWrap = document.getElementById('order-base-wrap');
        const rateWrap = document.getElementById('order-rate-wrap');
        if (curr !== defaultCurrency) {
            if (rateWrap) rateWrap.classList.remove('hidden');
            baseWrap.classList.remove('hidden');
            document.getElementById('order-base-total').textContent = (total * rate).toFixed(2);
        } else {
            if (rateWrap) rateWrap.classList.add('hidden');
            baseWrap.classList.add('hidden');
        }
    }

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
        rateInput.value = currSelect.value === defaultCurrency ? '1' : (opt?.dataset?.rate || '1');
        recalc();
    });

    rateInput.addEventListener('input', recalc);
    otherInput.addEventListener('input', recalc);
    vatInput.addEventListener('input', recalc);

    body.addEventListener('change', function (e) {
        if (e.target.classList.contains('item-product')) {
            const opt = e.target.options[e.target.selectedIndex];
            const row = e.target.closest('.order-item-row');
            const priceInput = row.querySelector('.item-price');
            if (opt?.dataset?.price && parseFloat(priceInput.value || 0) === 0) {
                priceInput.value = opt.dataset.price;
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
        if (e.target.classList.contains('remove-item') && body.querySelectorAll('.order-item-row').length > 1) {
            e.target.closest('.order-item-row').remove();
            recalc();
        }
    });

    addBtn.addEventListener('click', function () {
        const firstRow = body.querySelector('.order-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelectorAll('select, input').forEach(el => {
            if (el.name) {
                el.name = el.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
            }
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else if (el.classList.contains('item-qty')) el.value = '1';
            else el.value = '0';
        });
        clone.querySelector('.item-line-total').textContent = '0.00';
        body.appendChild(clone);
        nextIndex++;
        autoSelectSingleOptions(clone);
        recalc();
    });

    autoSelectSingleOptions(document);
    recalc();
});
</script>
