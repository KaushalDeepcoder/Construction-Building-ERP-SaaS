@php
    $existingItems = old('items');
    if ($existingItems === null) {
        if ($invoice && $invoice->items->isNotEmpty()) {
            $existingItems = $invoice->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'description' => $item->description,
                'unit' => $item->unit,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'discount' => (float) $item->discount,
                'vat_percent' => (float) $item->vat_percent,
            ])->values()->all();
        } else {
            $existingItems = [[
                'product_id' => '',
                'description' => '',
                'unit' => '',
                'quantity' => 1,
                'unit_price' => 0,
                'discount' => 0,
                'vat_percent' => $defaultVatPercent,
            ]];
        }
    }
    $orderPayloadMap = $orders->mapWithKeys(fn ($o) => [
        $o->id => [
            'customer_id' => $o->customer_id,
            'items' => $o->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'description' => $i->product?->name ?? 'Item',
                'unit' => $i->product?->unit?->short_name ?? '',
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'discount' => 0,
                'vat_percent' => (float) ($o->vat_percent ?? $defaultVatPercent),
            ])->values()->all(),
        ],
    ])->all();
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Order (Optional)</label>
        <select name="site_order_id" id="invoice-order" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Direct Invoice</option>
            @foreach ($orders as $o)
                <option value="{{ $o->id }}" @selected((string) old('site_order_id', $invoice->site_order_id ?? '') === (string) $o->id)>
                    {{ $o->order_number }} {{ $o->customer ? '- ' . $o->customer->name : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Customer</label>
        <select name="customer_id" id="invoice-customer" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Customer</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected((string) old('customer_id', $invoice->customer_id ?? ($customers->count() === 1 ? $customers->first()->id : '')) === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Invoice Date <span class="text-error-500">*</span></label>
        <input type="date" name="invoice_date" value="{{ old('invoice_date', $invoice?->invoice_date?->format('Y-m-d') ?? date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div class="sm:col-span-3">
        <label class="mb-1 block text-sm font-medium">Notes</label>
        <textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes', $invoice->notes ?? '') }}</textarea>
    </div>
</div>

<div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold">Invoice Items</h3>
        <button type="button" id="add-invoice-item" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50">+ Add Item</button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-3 py-2">Product</th>
                    <th class="px-3 py-2">Description *</th>
                    <th class="px-3 py-2 w-24">Unit</th>
                    <th class="px-3 py-2 w-24">Qty *</th>
                    <th class="px-3 py-2 w-28">Price *</th>
                    <th class="px-3 py-2 w-24">Disc.</th>
                    <th class="px-3 py-2 w-24">VAT %</th>
                    <th class="px-3 py-2 w-28 text-right">Total</th>
                    <th class="px-3 py-2 w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="invoice-items-body">
                @foreach ($existingItems as $idx => $item)
                    <tr class="invoice-item-row">
                        <td class="px-3 py-2">
                            <select name="items[{{ $idx }}][product_id]" class="inv-product h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                                <option value="">Custom</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}" data-name="{{ $prod->name }}" data-unit="{{ $prod->unit?->short_name ?? '' }}" data-price="{{ (float) ($prod->selling_price ?? 0) }}" @selected((string) ($item['product_id'] ?? '') === (string) $prod->id)>
                                        {{ $prod->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2"><input type="text" name="items[{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" required class="inv-desc h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2"><input type="text" name="items[{{ $idx }}][unit]" value="{{ $item['unit'] ?? '' }}" class="inv-unit h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2"><input type="number" step="0.001" min="0.001" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required class="inv-qty h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2"><input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? 0 }}" required class="inv-price h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2"><input type="number" step="0.01" min="0" name="items[{{ $idx }}][discount]" value="{{ $item['discount'] ?? 0 }}" class="inv-disc h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2"><input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][vat_percent]" value="{{ $item['vat_percent'] ?? $defaultVatPercent }}" class="inv-vat h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                        <td class="px-3 py-2 text-right font-medium inv-line-total">0.00</td>
                        <td class="px-3 py-2 text-right"><button type="button" class="remove-inv-item text-xs text-error-500 hover:underline">Remove</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="flex flex-col gap-3 rounded-xl bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-white/[0.03]">
    <div class="text-sm">
        Grand Total: <strong id="inv-grand-total" class="text-base text-brand-600">0.00</strong> {{ $defaultCurrencyCode }}
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('company.invoices.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Create Invoice' }}</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const orderMap = @json($orderPayloadMap);
    const body = document.getElementById('invoice-items-body');
    const addBtn = document.getElementById('add-invoice-item');
    const orderSelect = document.getElementById('invoice-order');
    const customerSelect = document.getElementById('invoice-customer');
    let nextIndex = body.querySelectorAll('.invoice-item-row').length;

    function recalc() {
        let grand = 0;
        body.querySelectorAll('.invoice-item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.inv-qty')?.value || 0);
            const price = parseFloat(row.querySelector('.inv-price')?.value || 0);
            const disc = parseFloat(row.querySelector('.inv-disc')?.value || 0);
            const vat = parseFloat(row.querySelector('.inv-vat')?.value || 0);
            const net = Math.max(0, (qty * price) - disc);
            const total = net + (net * (vat / 100));
            grand += total;
            row.querySelector('.inv-line-total').textContent = total.toFixed(2);
        });
        document.getElementById('inv-grand-total').textContent = grand.toFixed(2);
    }

    function addRow(data = null) {
        const firstRow = body.querySelector('.invoice-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelectorAll('select, input').forEach(el => {
            if (el.name) el.name = el.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
            if (data) {
                if (el.classList.contains('inv-product')) el.value = data.product_id || '';
                else if (el.classList.contains('inv-desc')) el.value = data.description || '';
                else if (el.classList.contains('inv-unit')) el.value = data.unit || '';
                else if (el.classList.contains('inv-qty')) el.value = data.quantity ?? 1;
                else if (el.classList.contains('inv-price')) el.value = data.unit_price ?? 0;
                else if (el.classList.contains('inv-disc')) el.value = data.discount ?? 0;
                else if (el.classList.contains('inv-vat')) el.value = data.vat_percent ?? 0;
            } else {
                if (el.tagName === 'SELECT') el.selectedIndex = 0;
                else if (el.classList.contains('inv-qty')) el.value = '1';
                else if (el.classList.contains('inv-desc') || el.classList.contains('inv-unit')) el.value = '';
                else el.value = '0';
            }
        });
        body.appendChild(clone);
        nextIndex++;
    }

    orderSelect?.addEventListener('change', function () {
        const info = orderMap[this.value];
        if (!info) return;
        if (info.customer_id && customerSelect) customerSelect.value = String(info.customer_id);
        if (Array.isArray(info.items) && info.items.length > 0) {
            while (body.querySelectorAll('.invoice-item-row').length > 1) {
                body.lastElementChild.remove();
            }
            const first = body.querySelector('.invoice-item-row');
            const d0 = info.items[0];
            first.querySelector('.inv-product').value = d0.product_id || '';
            first.querySelector('.inv-desc').value = d0.description || '';
            first.querySelector('.inv-unit').value = d0.unit || '';
            first.querySelector('.inv-qty').value = d0.quantity ?? 1;
            first.querySelector('.inv-price').value = d0.unit_price ?? 0;
            first.querySelector('.inv-disc').value = d0.discount ?? 0;
            first.querySelector('.inv-vat').value = d0.vat_percent ?? 0;
            for (let i = 1; i < info.items.length; i++) addRow(info.items[i]);
            recalc();
        }
    });

    body.addEventListener('change', function (e) {
        if (e.target.classList.contains('inv-product')) {
            const opt = e.target.options[e.target.selectedIndex];
            const row = e.target.closest('.invoice-item-row');
            if (opt?.dataset?.name) row.querySelector('.inv-desc').value = opt.dataset.name;
            if (opt?.dataset?.unit !== undefined) row.querySelector('.inv-unit').value = opt.dataset.unit;
            if (opt?.dataset?.price) row.querySelector('.inv-price').value = opt.dataset.price;
            recalc();
        }
    });

    body.addEventListener('input', recalc);
    body.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-inv-item') && body.querySelectorAll('.invoice-item-row').length > 1) {
            e.target.closest('.invoice-item-row').remove();
            recalc();
        }
    });
    addBtn.addEventListener('click', () => { addRow(); recalc(); });
    recalc();
});
</script>
