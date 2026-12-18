@php
    $selectedCurrency = strtoupper((string) old('currency', $expense->currency ?? $defaultCurrencyCode));
    $selectedRate = old('exchange_rate', $expense->exchange_rate ?? ($enabledCurrencies->first(fn ($cc) => strtoupper((string) $cc->currency?->code) === $selectedCurrency)?->exchange_rate ?? 1.0));
    $selectedMethod = old('payment_method', $expense->payment_method ?? 'cash');

    $existingItems = old('items');
    if ($existingItems === null) {
        $existingItems = ($expense && is_array($expense->items) && count($expense->items) > 0)
            ? $expense->items
            : [['product_id' => '', 'product_name' => '', 'qty' => '', 'rate' => '', 'amount' => 0]];
    }
    $showProducts = ($expense && is_array($expense->items) && count($expense->items) > 0) || old('items') !== null;

    $existingNotes = old('note_lines');
    if ($existingNotes === null) {
        if ($expense && is_array($expense->note_lines) && count($expense->note_lines) > 0) {
            $existingNotes = $expense->note_lines;
        } elseif ($expense && ! empty($expense->notes)) {
            $existingNotes = [$expense->notes];
        } else {
            $existingNotes = [''];
        }
    }
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Site</label>
        <select name="site_id" id="expense-site" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select site</option>
            @foreach ($sites as $s)
                <option value="{{ $s->id }}" @selected((string) old('site_id', $expense->site_id ?? '') === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Employee</label>
        <select name="user_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select employee</option>
            @foreach ($employees as $emp)
                <option value="{{ $emp->id }}" @selected((string) old('user_id', $expense->user_id ?? ($employees->count() === 1 ? $employees->first()->id : '')) === (string) $emp->id)>{{ $emp->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <div class="mb-1 flex items-center justify-between">
            <label class="block text-sm font-medium">Expense category <span class="text-error-500">*</span></label>
            <a href="{{ route('company.expense-categories.index') }}" class="text-xs text-brand-500 hover:underline">Manage categories</a>
        </div>
        @if ($expenseCategories->isNotEmpty())
            <select name="expense_category_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">Select category</option>
                @foreach ($expenseCategories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) old('expense_category_id', $expense->expense_category_id ?? ($expenseCategories->count() === 1 ? $expenseCategories->first()->id : '')) === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        @else
            <input type="text" name="category" value="{{ old('category', $expense->category ?? '') }}" required placeholder="Category / Cost Head *" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @endif
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Date <span class="text-error-500">*</span></label>
        <input type="date" name="expense_date" value="{{ old('expense_date', $expense?->expense_date?->format('Y-m-d') ?? date('Y-m-d')) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Method <span class="text-error-500">*</span></label>
        <select name="payment_method" id="expense-method" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="cash" @selected($selectedMethod === 'cash')>Cash</option>
            <option value="cash_in_hand" @selected($selectedMethod === 'cash_in_hand')>Cash In-Hand</option>
            <option value="bank_transfer" @selected($selectedMethod === 'bank_transfer')>Bank Transfer</option>
            <option value="cheque" @selected($selectedMethod === 'cheque')>Cheque</option>
            <option value="upi" @selected($selectedMethod === 'upi')>UPI / Mobile</option>
        </select>
    </div>
    <div id="expense-bank-wrap" class="{{ in_array($selectedMethod, ['cash', 'cash_in_hand'], true) ? 'hidden' : '' }}">
        <label class="mb-1 block text-sm font-medium">Bank account</label>
        <select name="bank_account_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Account</option>
            @foreach ($bankAccounts as $b)
                <option value="{{ $b->id }}" @selected((string) old('bank_account_id', $expense->bank_account_id ?? ($bankAccounts->count() === 1 ? $bankAccounts->first()->id : '')) === (string) $b->id)>{{ $b->bank_name }} ({{ $b->account_number }})</option>
            @endforeach
        </select>
    </div>
    <div id="expense-cash-in-hand-wrap" class="{{ $selectedMethod === 'cash_in_hand' ? '' : 'hidden' }}">
        <label class="mb-1 block text-sm font-medium">Cash In-Hand Holder <span class="text-error-500">*</span></label>
        <select name="cash_in_hand_id" id="expense-cash-holder" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">Select Cash In-Hand Holder</option>
            @foreach ($cashInHandHolders ?? [] as $cih)
                <option value="{{ $cih->id }}" data-site-id="{{ $cih->site_id }}" @selected((string) old('cash_in_hand_id', $expense->cash_in_hand_id ?? '') === (string) $cih->id)>
                    {{ $cih->user?->name ?? 'Employee' }} — {{ $cih->site?->name ?? 'General' }} ({{ \App\Support\Money::format($cih->current_balance, $defaultCurrencyCode) }})
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Currency <span class="text-error-500">*</span></label>
        <select name="currency" id="expense-currency" data-default-currency="{{ $defaultCurrencyCode }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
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
    <div id="expense-rate-wrap" class="{{ $selectedCurrency === strtoupper($defaultCurrencyCode) ? 'hidden' : '' }}">
        <label class="mb-1 block text-sm font-medium">Rate (to {{ $defaultCurrencyCode }}) <span class="text-error-500">*</span></label>
        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" id="expense-rate" value="{{ $selectedRate }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">
            Amount paid <span class="text-error-500">*</span>
            <span id="expense-auto-calc-badge" class="hidden text-xs font-normal text-gray-400">(Auto-calculated)</span>
        </label>
        <input type="number" step="0.01" min="0" name="amount" id="expense-amount" value="{{ old('amount', $expense->amount ?? '0.00') }}" required placeholder="0.00" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <p id="expense-base-preview" class="mt-1 text-xs text-gray-500"></p>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Title</label>
        <input type="text" name="title" value="{{ old('title', $expense->title ?? '') }}" placeholder="Optional title..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1 block text-sm font-medium">Reference</label>
        <input type="text" name="reference" value="{{ old('reference', $expense->reference ?? '') }}" placeholder="Cheque / transfer no." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
    </div>
</div>

{{-- Products Section --}}
<div class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <div>
        <button type="button" id="toggle-expense-products" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">
            {{ $showProducts ? '− Hide products' : '+ Add products' }}
        </button>
    </div>

    <div id="expense-products-wrap" class="{{ $showProducts ? '' : 'hidden' }} overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-3 py-2 w-12">No.</th>
                    <th class="px-3 py-2">Product</th>
                    <th class="px-3 py-2 w-28">Qty</th>
                    <th class="px-3 py-2 w-32">Rate</th>
                    <th class="px-3 py-2 w-32 text-right">Amount</th>
                    <th class="px-3 py-2 w-24 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800" id="expense-items-body">
                @foreach ($existingItems as $idx => $item)
                    @php $useSelect = ! empty($item['product_id']); @endphp
                    <tr class="expense-item-row">
                        <td class="px-3 py-2 text-xs text-gray-500 exp-row-no">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2 space-y-1">
                            <input type="text" name="items[{{ $idx }}][product_name]" value="{{ $item['product_name'] ?? '' }}" placeholder="Enter product name" class="exp-prod-name h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 {{ $useSelect ? 'hidden' : '' }}" />
                            <select name="items[{{ $idx }}][product_id]" class="exp-prod-select h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 {{ $useSelect ? '' : 'hidden' }}">
                                <option value="">Select product</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}" data-name="{{ $prod->name }}" data-price="{{ (float) ($prod->purchase_price ?? 0) }}" @selected((string) ($item['product_id'] ?? '') === (string) $prod->id)>
                                        {{ $prod->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" class="toggle-prod-mode text-[11px] font-medium text-brand-500 hover:underline">
                                {{ $useSelect ? 'Enter custom product name' : 'Select from product list' }}
                            </button>
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" step="0.001" min="0" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?? '' }}" placeholder="Qty" class="exp-qty h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                        </td>
                        <td class="px-3 py-2">
                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][rate]" value="{{ $item['rate'] ?? '' }}" placeholder="Rate" class="exp-rate h-9 w-full rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm dark:border-gray-700" />
                        </td>
                        <td class="px-3 py-2 text-right font-medium exp-line-amount">0.00</td>
                        <td class="px-3 py-2 text-right space-x-1">
                            <button type="button" class="add-exp-item rounded bg-brand-50 px-2 py-1 text-xs font-medium text-brand-600 hover:bg-brand-100">+</button>
                            <button type="button" class="remove-exp-item rounded bg-error-50 px-2 py-1 text-xs font-medium text-error-600 hover:bg-error-100">&times;</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t border-gray-200 bg-gray-50/70 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <td colspan="4" class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Products Total</td>
                    <td class="px-3 py-2 text-right font-bold" id="expense-products-total">0.00</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- Notes & Attachments --}}
<div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2 dark:border-gray-800">
    <div class="space-y-2">
        <label class="block text-sm font-medium">Notes</label>
        <div id="expense-notes-list" class="space-y-2">
            @foreach ($existingNotes as $noteText)
                <div class="flex items-center gap-2 expense-note-row">
                    <input type="text" name="note_lines[]" value="{{ $noteText }}" placeholder="Enter note" class="h-10 flex-1 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                    <button type="button" class="remove-exp-note rounded-lg border border-gray-300 px-2.5 py-2 text-xs text-error-500 hover:bg-error-50 dark:border-gray-700">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" id="add-exp-note" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">+ Add more</button>
    </div>

    <div class="space-y-2">
        <label class="block text-sm font-medium">Attachments</label>
        <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 p-4 text-center hover:border-brand-500 dark:border-gray-700">
            <span class="text-xs font-medium text-brand-600">Choose Files (Drag &amp; drop or browse)</span>
            <span class="mt-0.5 text-[11px] text-gray-400">Images or documents, max 5 MB each</span>
            <input type="file" name="attachments[]" multiple class="hidden" id="expense-attachments-input" />
        </label>
        <div id="expense-attachments-names" class="text-xs text-gray-500"></div>
        @if ($expense && ! empty($expense->attachments))
            <ul class="space-y-1 text-xs">
                @foreach ($expense->attachments as $att)
                    <li>
                        <a href="{{ asset('storage/' . ($att['path'] ?? '')) }}" target="_blank" class="text-brand-600 hover:underline">{{ $att['name'] ?? 'Attachment' }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <a href="{{ route('company.expenses.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
    <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Record Expense' }}</button>
</div>
