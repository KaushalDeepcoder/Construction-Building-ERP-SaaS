@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Add Return</h1>
        <a href="{{ route('company.returns.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.returns.store') }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Return Type <span class="text-error-500">*</span></label>
                <select name="type" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="site_return" @selected(old('type') === 'site_return')>Site Return</option>
                    <option value="store_return" @selected(old('type') === 'store_return')>Store Return</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Order (Optional)</label>
                <select name="order_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Order</option>
                    @foreach ($orders as $o)
                        <option value="{{ $o->id }}" @selected((string) old('order_id') === (string) $o->id)>{{ $o->order_number }} {{ $o->site ? '- ' . $o->site->name : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Date <span class="text-error-500">*</span></label>
                <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Site</label>
                <select name="site_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Site</option>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((string) old('site_id') === (string) $site->id)>{{ $site->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Reason</label>
                <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Return reason..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>

        <div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold">Return Items</h3>
                <button type="button" id="add-return-item" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50">+ Add Item</button>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                        <tr>
                            <th class="px-3 py-2">Product *</th>
                            <th class="px-3 py-2 w-32">Return Qty *</th>
                            <th class="px-3 py-2 w-32 text-center">Adjust Stock</th>
                            <th class="px-3 py-2 w-20 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="return-items-body">
                        <tr class="return-item-row">
                            <td class="px-3 py-2">
                                <select name="items[0][product_id]" required class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                                    <option value="">Select Product</option>
                                    @foreach ($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" step="0.001" min="0.001" name="items[0][return_quantity]" value="1" required class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                            </td>
                            <td class="px-3 py-2 text-center">
                                <input type="checkbox" name="items[0][adjust_stock]" value="1" checked class="rounded border-gray-300" />
                            </td>
                            <td class="px-3 py-2 text-right">
                                <button type="button" class="remove-ret-item text-xs text-error-500 hover:underline">Remove</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ route('company.returns.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Record Return</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const body = document.getElementById('return-items-body');
    const addBtn = document.getElementById('add-return-item');
    let nextIndex = 1;

    addBtn.addEventListener('click', function () {
        const clone = body.querySelector('.return-item-row').cloneNode(true);
        clone.querySelectorAll('select, input').forEach(el => {
            if (el.name) el.name = el.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else if (el.type === 'checkbox') el.checked = true;
            else el.value = '1';
        });
        body.appendChild(clone);
        nextIndex++;
    });

    body.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-ret-item') && body.querySelectorAll('.return-item-row').length > 1) {
            e.target.closest('.return-item-row').remove();
        }
    });
});
</script>
@endsection
