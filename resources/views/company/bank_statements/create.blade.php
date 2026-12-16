@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">New Bank Statement</h1>
        <a href="{{ route('company.bank-statements.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.bank-statements.store') }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-sm font-medium">Bank Account *</label>
                <select name="bank_account_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Select Account</option>
                    @foreach ($bankAccounts as $ba)
                        <option value="{{ $ba->id }}" @selected((string) old('bank_account_id', $bankAccounts->count() === 1 ? $bankAccounts->first()->id : '') === (string) $ba->id)>{{ $ba->bank_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Period From *</label>
                <input type="date" name="period_from" value="{{ old('period_from', date('Y-m-01')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Period To *</label>
                <input type="date" name="period_to" value="{{ old('period_to', date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Opening Balance ({{ $defaultCurrencyCode }}) *</label>
                <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="auto_populate" value="1" checked id="auto-populate-lines" class="rounded border-gray-300" />
            <span>Auto-populate lines from recorded payments in this period</span>
        </label>

        <div id="manual-lines-wrap" class="hidden space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold">Manual Statement Lines</h3>
                <button type="button" id="add-bst-line" class="rounded-lg border border-brand-500 px-3 py-1.5 text-xs font-medium text-brand-600">+ Add Line</button>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800">
                        <tr>
                            <th class="px-3 py-2 w-36">Date</th>
                            <th class="px-3 py-2">Description</th>
                            <th class="px-3 py-2 w-32">Reference</th>
                            <th class="px-3 py-2 w-28">Debit</th>
                            <th class="px-3 py-2 w-28">Credit</th>
                            <th class="px-3 py-2 w-16"></th>
                        </tr>
                    </thead>
                    <tbody id="bst-lines-body" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr class="bst-line-row">
                            <td class="px-3 py-2"><input type="date" name="lines[0][line_date]" value="{{ date('Y-m-d') }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                            <td class="px-3 py-2"><input type="text" name="lines[0][description]" placeholder="Description" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                            <td class="px-3 py-2"><input type="text" name="lines[0][reference]" placeholder="Ref" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                            <td class="px-3 py-2"><input type="number" step="0.01" min="0" name="lines[0][debit]" value="0" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                            <td class="px-3 py-2"><input type="number" step="0.01" min="0" name="lines[0][credit]" value="0" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700" /></td>
                            <td class="px-3 py-2 text-right"><button type="button" class="remove-bst-line text-xs text-error-500">Remove</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ route('company.bank-statements.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700">Cancel</a>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Create Statement</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const autoCheck = document.getElementById('auto-populate-lines');
    const manualWrap = document.getElementById('manual-lines-wrap');
    const body = document.getElementById('bst-lines-body');
    let nextIdx = 1;

    function syncManual() {
        manualWrap.classList.toggle('hidden', autoCheck.checked);
    }
    autoCheck.addEventListener('change', syncManual);
    syncManual();

    document.getElementById('add-bst-line').addEventListener('click', function () {
        const clone = body.querySelector('.bst-line-row').cloneNode(true);
        clone.querySelectorAll('input').forEach(el => {
            if (el.name) el.name = el.name.replace(/lines\[\d+\]/, `lines[${nextIdx}]`);
            if (el.type === 'number') el.value = '0';
            else if (el.type !== 'date') el.value = '';
        });
        body.appendChild(clone);
        nextIdx++;
    });

    body.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-bst-line') && body.querySelectorAll('.bst-line-row').length > 1) {
            e.target.closest('.bst-line-row').remove();
        }
    });
});
</script>
@endsection
