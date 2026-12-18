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
    $productMeta = $products->mapWithKeys(function ($prod) {
        $primaryImg = $prod->images->firstWhere('is_primary', true) ?? $prod->images->first();
        return [
            $prod->id => [
                'image' => $primaryImg ? asset('storage/' . $primaryImg->image_path) : '',
                'price' => (float) ($prod->selling_price ?? 0),
            ],
        ];
    });
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Site <span class="text-error-500">*</span></label>
        <select name="site_id" id="order-site" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Site</option>
            @foreach ($sites as $site)
                @php
                    $defaultSiteCustomer = $site->customer_id ?? $site->customers->first()?->id ?? '';
                    $defaultSiteSupervisor = $site->manager_id ?? $site->managers->first()?->id ?? '';
                @endphp
                <option
                    value="{{ $site->id }}"
                    data-customer-id="{{ $defaultSiteCustomer }}"
                    data-supervisor-id="{{ $defaultSiteSupervisor }}"
                    @selected((string) old('site_id', $order->site_id ?? '') === (string) $site->id)
                >{{ $site->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Customer <span class="text-error-500">*</span></label>
        <select name="customer_id" id="order-customer" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select customer (not needed for LPO)</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected((string) old('customer_id', $order->customer_id ?? '') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Site Supervisor</label>
        <select name="site_manager_id" id="order-supervisor" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Site Supervisor</option>
            @foreach ($supervisors ?? [] as $sup)
                <option value="{{ $sup->id }}" @selected((string) old('site_manager_id', $order->site_manager_id ?? '') === (string) $sup->id)>{{ $sup->name }}</option>
            @endforeach
        </select>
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
        <label class="mb-1 block text-sm font-medium">Expected Delivery Date</label>
        <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $order?->expected_delivery_date?->format('Y-m-d') ?? date('Y-m-d')) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Currency <span class="text-error-500">*</span></label>
        <select name="currency" id="order-currency" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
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
                    <th class="px-3 py-2 w-16">Image</th>
                    <th class="px-3 py-2 min-w-[280px]">Product *</th>
                    <th class="px-3 py-2 w-28">Qty *</th>
                    <th class="px-3 py-2 w-32">Unit Price (<span class="order-curr-symbol">{{ $selectedCurrency }}</span>) *</th>
                    <th class="px-3 py-2 w-32 text-right">Line Total (<span class="order-curr-symbol">{{ $selectedCurrency }}</span>)</th>
                    <th class="px-3 py-2 w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="order-items-body">
                @foreach ($existingItems as $idx => $item)
                    @php
                        $pid = (int) ($item['product_id'] ?? 0);
                        $meta = $productMeta[$pid] ?? ['image' => ''];
                    @endphp
                    <tr class="order-item-row">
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
                                        data-image="{{ $pm['image'] ?? '' }}"
                                        @selected((string) ($item['product_id'] ?? '') === (string) $prod->id)
                                    >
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

<div class="grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 lg:grid-cols-12 dark:border-gray-800">
    {{-- Left Card: Other Charges & Note --}}
    <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-xs lg:col-span-7 dark:border-gray-800 dark:bg-white/[0.02]">
        <div class="space-y-3">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Other charges</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Amount (<span class="order-curr-label">{{ $selectedCurrency }}</span>)</label>
                    <input type="number" step="0.01" min="0" name="other_charges" id="order-other-charges" value="{{ old('other_charges', $order->other_charges ?? 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-5">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Note</label>
                    <input type="text" name="other_charges_note" value="{{ old('other_charges_note', $order->other_charges_note ?? '') }}" placeholder="Transport, packing, etc." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">VAT %</label>
                    <input type="number" step="0.01" min="0" max="100" name="vat_percent" id="order-vat" value="{{ old('vat_percent', $order->vat_percent ?? $defaultVatPercent ?? 15) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
            </div>
        </div>

        <div class="border-t border-gray-100 pt-3 dark:border-gray-800">
            <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Note</label>
            <textarea name="note" rows="2" placeholder="Optional order notes..." class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('note', $order->note ?? '') }}</textarea>
        </div>
    </div>

    {{-- Right Card: Price Summary --}}
    <div class="flex flex-col justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-xs lg:col-span-5 dark:border-gray-800 dark:bg-white/[0.02]">
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Price Summary</h3>
            </div>

            <div class="space-y-2.5 text-sm">
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>Subtotal</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="order-subtotal">0.00</span>
                </div>
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>Other charges</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="order-other-total">0.00</span>
                </div>
                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                    <span>VAT (<span id="order-vat-pct">0</span>%)</span>
                    <span class="font-medium text-gray-900 dark:text-white" id="order-tax-total">0.00</span>
                </div>

                <div class="flex items-center justify-between border-t border-gray-200 pt-3 text-base font-semibold dark:border-gray-800">
                    <span class="text-gray-900 dark:text-white">Grand Total (<span class="order-curr-label">{{ $selectedCurrency }}</span>)</span>
                    <span class="text-brand-600" id="order-grand-total">0.00</span>
                </div>

                <div id="order-base-wrap" class="flex items-center justify-between pt-1 text-xs text-gray-500 hidden">
                    <span>Base Equivalent ({{ $defaultCurrencyCode }})</span>
                    <strong id="order-base-total">0.00</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="flex items-center justify-end gap-3 pt-1">
    <a href="{{ route('company.orders.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
    <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Create Order' }}</button>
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

    function fmtMoney(n) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalc() {
        const currOpt = currSelect.options[currSelect.selectedIndex];
        const curr = currSelect.value || defaultCurrency;
        const symbol = currOpt?.dataset?.symbol || curr;

        let subtotal = 0;
        body.querySelectorAll('.order-item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
            const price = parseFloat(row.querySelector('.item-price')?.value || 0);
            const line = qty * price;
            subtotal += line;
            row.querySelector('.item-line-total').textContent = `${symbol} ${fmtMoney(line)}`;
        });
        const other = parseFloat(otherInput?.value || 0);
        const vat = parseFloat(vatInput?.value || 0);
        const taxAmount = subtotal * (vat / 100);
        const total = subtotal + other + taxAmount;
        const rate = curr === defaultCurrency ? 1 : parseFloat(rateInput.value || 1);

        document.getElementById('order-subtotal').textContent = fmtMoney(subtotal);
        document.getElementById('order-other-total').textContent = fmtMoney(other);
        document.getElementById('order-vat-pct').textContent = Number(vat.toFixed(2));
        document.getElementById('order-tax-total').textContent = fmtMoney(taxAmount);
        document.getElementById('order-grand-total').textContent = fmtMoney(total);
        document.querySelectorAll('.order-curr-label').forEach(el => el.textContent = curr);
        document.querySelectorAll('.order-curr-symbol').forEach(el => el.textContent = symbol);

        const baseWrap = document.getElementById('order-base-wrap');
        const rateWrap = document.getElementById('order-rate-wrap');
        if (curr !== defaultCurrency) {
            if (rateWrap) rateWrap.classList.remove('hidden');
            baseWrap.classList.remove('hidden');
            document.getElementById('order-base-total').textContent = fmtMoney(total * rate);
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
            const imgWrap = row.querySelector('.item-img-wrap');
            if (opt?.dataset?.price && parseFloat(priceInput.value || 0) === 0) {
                priceInput.value = opt.dataset.price;
            }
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
        const imgWrap = clone.querySelector('.item-img-wrap');
        if (imgWrap) imgWrap.innerHTML = '-';
        clone.querySelector('.item-line-total').textContent = '0.00';
        body.appendChild(clone);
        nextIndex++;
        autoSelectSingleOptions(clone);
        recalc();
    });

    const siteSelect = document.getElementById('order-site');
    const customerSelect = document.getElementById('order-customer');
    const supervisorSelect = document.getElementById('order-supervisor');

    function syncSiteAssignments(onlyIfEmpty = false) {
        if (!siteSelect) return;
        const opt = siteSelect.options[siteSelect.selectedIndex];
        const custId = opt?.dataset?.customerId || '';
        const supId = opt?.dataset?.supervisorId || '';
        if (customerSelect && custId && (!onlyIfEmpty || !customerSelect.value)) {
            customerSelect.value = custId;
            customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (supervisorSelect && supId && (!onlyIfEmpty || !supervisorSelect.value)) {
            supervisorSelect.value = supId;
            supervisorSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    siteSelect?.addEventListener('change', () => syncSiteAssignments(false));

    autoSelectSingleOptions(document);
    syncSiteAssignments(true);
    recalc();
});
</script>
