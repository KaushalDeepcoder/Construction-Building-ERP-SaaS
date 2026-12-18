@extends('layouts.app')

@section('content')
@php
    $productList = $products->map(function ($p) {
        $primaryImg = $p->images->firstWhere('is_primary', true) ?? $p->images->first();
        return [
            'id' => $p->id,
            'name' => $p->name,
            'unit' => $p->unit?->short_name ?? $p->unit?->name ?? '',
            'image' => $primaryImg ? asset('storage/' . $primaryImg->image_path) : '',
        ];
    })->values();

    $initialRows = collect(old('items', [['product_id' => '', 'quantity' => 1]]))->values()->map(function ($item, $i) {
        return [
            'key' => $i + 1,
            'product_id' => (string) ($item['product_id'] ?? ''),
            'quantity' => (float) ($item['quantity'] ?? 1),
            'search' => '',
            'open' => false,
        ];
    })->values();
@endphp

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Site Stock Transfers</h1>
        <p class="mt-1 text-sm text-gray-500">Transfer material stock between construction sites.</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('company.site-stock-transfers.store') }}"
        x-data="siteStockTransferForm({{ \Illuminate\Support\Js::from($productList) }}, {{ \Illuminate\Support\Js::from($initialRows) }})"
        @submit="validateBeforeSubmit($event)"
        class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]"
    >
        @csrf

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">From Site <span class="text-error-500">*</span></label>
                <select name="from_site_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select From Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('from_site_id') === (string) $site->id)>{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">To Site <span class="text-error-500">*</span></label>
                <select name="to_site_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select To Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('to_site_id') === (string) $site->id)>{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Expected Delivery Date</label>
                <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Notes</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional note" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>

        <div class="overflow-visible rounded-xl border border-gray-200 dark:border-gray-800">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50/80 text-xs font-semibold uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                    <tr>
                        <th class="px-4 py-3 w-20">Image</th>
                        <th class="px-4 py-3">Product <span class="text-error-500">*</span></th>
                        <th class="px-4 py-3 w-56">Quantity <span class="text-error-500">*</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <template x-for="(row, idx) in rows" :key="row.key">
                        <tr class="align-middle">
                            <td class="px-4 py-3">
                                <div class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                                    <template x-if="getProduct(row.product_id)?.image">
                                        <img :src="getProduct(row.product_id).image" :alt="getProduct(row.product_id).name" class="h-full w-full object-cover" />
                                    </template>
                                    <template x-if="!getProduct(row.product_id)?.image">
                                        <svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <rect x="3" y="3" width="18" height="18" rx="2" />
                                            <circle cx="8.5" cy="8.5" r="1.5" />
                                            <path d="M21 15l-5-5L5 21" />
                                        </svg>
                                    </template>
                                </div>
                            </td>

                            <td class="px-4 py-3" :class="row.open ? 'relative z-50' : 'relative z-0'">
                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id" />
                                <input type="hidden" :name="`items[${idx}][location]`" value="main" />

                                <div class="relative" :class="row.open ? 'z-50' : 'z-0'" @click.outside="row.open = false">
                                    <button
                                        type="button"
                                        @click="toggleDropdown(row)"
                                        class="flex h-10 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 text-left text-sm transition hover:border-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900"
                                    >
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <template x-if="getProduct(row.product_id)">
                                                <span class="flex min-w-0 items-center gap-2.5">
                                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                                        <template x-if="getProduct(row.product_id).image">
                                                            <img :src="getProduct(row.product_id).image" alt="" class="h-full w-full object-cover" />
                                                        </template>
                                                        <template x-if="!getProduct(row.product_id).image">
                                                            <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                                                <path d="M21 15l-5-5L5 21" />
                                                            </svg>
                                                        </template>
                                                    </span>
                                                    <span class="truncate font-medium text-gray-900 dark:text-white" x-text="getProduct(row.product_id).name"></span>
                                                    <span x-show="getProduct(row.product_id).unit" class="shrink-0 text-xs text-gray-400" x-text="`(${getProduct(row.product_id).unit})`"></span>
                                                </span>
                                            </template>
                                            <template x-if="!getProduct(row.product_id)">
                                                <span class="text-gray-400">Select Product</span>
                                            </template>
                                        </span>
                                        <svg class="h-4 w-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                        </svg>
                                    </button>

                                    <div
                                        x-show="row.open"
                                        x-cloak
                                        x-transition
                                        class="absolute left-0 z-[100] mt-1.5 w-full min-w-[280px] rounded-xl border border-gray-200 bg-white shadow-xl ring-1 ring-black/5 dark:border-gray-700 dark:bg-gray-900"
                                    >
                                        <div class="border-b border-gray-100 p-2 dark:border-gray-800">
                                            <input
                                                type="text"
                                                x-model="row.search"
                                                placeholder="Search product..."
                                                class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-700 dark:bg-gray-800"
                                            />
                                        </div>
                                        <div class="max-h-60 overflow-y-auto py-1">
                                            <template x-for="prod in filteredProducts(row.search)" :key="prod.id">
                                                <button
                                                    type="button"
                                                    @click="selectProduct(row, prod.id)"
                                                    class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm transition hover:bg-gray-50 dark:hover:bg-gray-800"
                                                    :class="String(row.product_id) === String(prod.id) ? 'bg-brand-50/70 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'"
                                                >
                                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                                        <template x-if="prod.image">
                                                            <img :src="prod.image" :alt="prod.name" class="h-full w-full object-cover" />
                                                        </template>
                                                        <template x-if="!prod.image">
                                                            <svg class="h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                                                <path d="M21 15l-5-5L5 21" />
                                                            </svg>
                                                        </template>
                                                    </span>
                                                    <span class="min-w-0 flex-1 truncate font-medium" x-text="prod.name"></span>
                                                    <span x-show="prod.unit" class="shrink-0 text-xs text-gray-400" x-text="prod.unit"></span>
                                                </button>
                                            </template>
                                            <div x-show="filteredProducts(row.search).length === 0" class="px-3 py-3 text-center text-xs text-gray-400">
                                                No products found
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="stepQty(row, -1)"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                            title="Decrease quantity"
                                        >-</button>
                                        <input
                                            type="number"
                                            :name="`items[${idx}][quantity]`"
                                            x-model.number="row.quantity"
                                            min="0.001"
                                            step="0.001"
                                            required
                                            placeholder="Qty"
                                            class="h-9 w-20 rounded-lg border border-gray-300 bg-transparent px-2 text-center text-sm dark:border-gray-700"
                                        />
                                        <button
                                            type="button"
                                            @click="stepQty(row, 1)"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                            title="Increase quantity"
                                        >+</button>
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeRow(idx)"
                                        x-show="rows.length > 1"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-error-200 bg-error-50 text-error-600 transition hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/10"
                                        title="Remove row"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193V3.75A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4z" clip-rule="evenodd" /></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <p x-show="formError" x-cloak class="text-xs font-medium text-error-600" x-text="formError"></p>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <button
                type="button"
                @click="addRow()"
                class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
            >
                <span>+</span>
                <span>Add Another Product</span>
            </button>
            <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white shadow-xs transition hover:bg-brand-600">
                Site Stock Transfer
            </button>
        </div>
    </form>

    <section class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Recent Site Transfers</h2>
            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $transfers->total() }}</span>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Reference</th>
                    <th class="px-5 py-3">Transfer Date</th>
                    <th class="px-5 py-3">From Site</th>
                    <th class="px-5 py-3">To Site</th>
                    <th class="px-5 py-3">Expected Delivery</th>
                    <th class="px-5 py-3">Product Details</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($transfers as $transfer)
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-5 py-3 font-medium">{{ $transfer->reference_no }}</td>
                        <td class="px-5 py-3">{{ \App\Support\DateFormat::format($transfer->transfer_date) }}</td>
                        <td class="px-5 py-3">{{ $transfer->fromSite->name }}</td>
                        <td class="px-5 py-3">{{ $transfer->toSite->name }}</td>
                        <td class="px-5 py-3">{{ \App\Support\DateFormat::format($transfer->expected_delivery_date) }}</td>
                        <td class="px-5 py-3">
                            @foreach ($transfer->items as $item)
                                <div class="text-xs">{{ $item->product->name }} · <span class="font-medium">{{ $item->quantity }}</span></div>
                            @endforeach
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                {{ str($transfer->status)->replace('_', ' ')->title() }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="inline-flex flex-wrap justify-end gap-2 text-xs font-medium">
                                @if ($transfer->status === 'pending_approval')
                                    <form method="POST" action="{{ route('company.site-stock-transfers.approve', $transfer) }}">@csrf<button class="text-brand-600 hover:underline">Approve</button></form>
                                    <form method="POST" action="{{ route('company.site-stock-transfers.reject', $transfer) }}">@csrf<button class="text-error-600 hover:underline">Reject</button></form>
                                @elseif ($transfer->status === 'approved')
                                    <form method="POST" action="{{ route('company.site-stock-transfers.dispatch', $transfer) }}">@csrf<button class="text-brand-600 hover:underline">Dispatch</button></form>
                                @elseif ($transfer->status === 'in_transit')
                                    <form method="POST" action="{{ route('company.site-stock-transfers.receive', $transfer) }}">@csrf<button class="text-brand-600 hover:underline">Receive</button></form>
                                @endif
                                @if (in_array($transfer->status, ['pending_approval', 'approved'], true))
                                    <form method="POST" action="{{ route('company.site-stock-transfers.cancel', $transfer) }}">@csrf<button class="text-gray-500 hover:underline">Cancel</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-8 text-center text-gray-500">No site transfers found.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($transfers->hasPages())
            <div class="border-t border-gray-200 p-4 dark:border-gray-800">{{ $transfers->links() }}</div>
        @endif
    </section>

    <section class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Site Stock Balances</h2>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Site</th>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Location</th>
                    <th class="px-5 py-3">Quantity</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($stock as $balance)
                    <tr>
                        <td class="px-5 py-3">{{ $balance->site->name }}</td>
                        <td class="px-5 py-3">{{ $balance->product->name }}</td>
                        <td class="px-5 py-3">{{ $balance->location }}</td>
                        <td class="px-5 py-3 font-medium">{{ $balance->quantity }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No site stock balances recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($stock->hasPages())
            <div class="border-t border-gray-200 p-4 dark:border-gray-800">{{ $stock->links() }}</div>
        @endif
    </section>
</div>

<script>
function siteStockTransferForm(products, initialRows) {
    return {
        products: products || [],
        rows: (initialRows && initialRows.length) ? initialRows : [{ key: 1, product_id: '', quantity: 1, search: '', open: false }],
        nextKey: ((initialRows && initialRows.length) ? initialRows.length : 1) + 1,
        formError: '',
        getProduct(id) {
            if (!id) return null;
            return this.products.find(p => String(p.id) === String(id)) || null;
        },
        filteredProducts(search) {
            const q = (search || '').trim().toLowerCase();
            if (!q) return this.products;
            return this.products.filter(p => (p.name || '').toLowerCase().includes(q));
        },
        toggleDropdown(row) {
            const wasOpen = row.open;
            this.rows.forEach(r => { r.open = false; });
            row.open = !wasOpen;
            if (row.open) row.search = '';
        },
        selectProduct(row, id) {
            row.product_id = String(id);
            row.open = false;
            this.formError = '';
        },
        stepQty(row, delta) {
            const next = Math.max(0.001, Math.round(((Number(row.quantity) || 0) + delta) * 1000) / 1000);
            row.quantity = next;
        },
        addRow() {
            this.rows.push({ key: this.nextKey++, product_id: '', quantity: 1, search: '', open: false });
        },
        removeRow(idx) {
            if (this.rows.length <= 1) return;
            this.rows.splice(idx, 1);
        },
        validateBeforeSubmit(event) {
            const missing = this.rows.some(r => !r.product_id);
            if (missing) {
                event.preventDefault();
                this.formError = 'Please select a product for every row before submitting.';
            }
        }
    };
}
</script>
@endsection
