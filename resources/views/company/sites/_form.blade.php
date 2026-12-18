@php
    $isEdit = isset($site);
    $selectedCustomers = old('customer_ids', $isEdit ? $site->customers->pluck('id')->all() : []);
    if ($isEdit && empty($selectedCustomers) && $site->customer_id) {
        $selectedCustomers = [$site->customer_id];
    }
    $selectedSupervisors = old('supervisor_ids', $isEdit ? $site->managers->pluck('id')->all() : []);
    if ($isEdit && empty($selectedSupervisors) && $site->manager_id) {
        $selectedSupervisors = [$site->manager_id];
    }
    $selectedCurrencyCode = old('budget_currency_code', $defaultCurrencyCode ?? 'USD');
    $selectedCompanyCurrency = $enabledCurrencies->first(fn ($cc) => $cc->currency?->code === $selectedCurrencyCode);
    $currentCurrency = $selectedCompanyCurrency?->currency ?? $enabledCurrencies->first()?->currency;
    $budgetIsDefaultCurrency = (bool) ($selectedCompanyCurrency?->is_default ?? true);
    $baseCurrencyCode = $enabledCurrencies->first(fn ($cc) => $cc->is_default)?->currency?->code ?? $selectedCurrencyCode;
    $budgetRate = old('budget_exchange_rate', ($isEdit && strtoupper((string) $site->budget_currency_code) === strtoupper($selectedCurrencyCode))
        ? (float) $site->budget_exchange_rate
        : (float) ($selectedCompanyCurrency?->exchange_rate ?: 1));

    $customerOptions = $customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all();
    $supervisorOptions = $managers->map(fn ($u) => ['value' => $u->id, 'label' => $u->name])->values()->all();
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="rounded-2xl border border-gray-200 bg-white p-5 space-y-5 dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label class="mb-1 block text-sm font-medium">Site Code *</label>
            <input type="text" name="code" value="{{ old('code', $site->code ?? '') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Site Name *</label>
            <input type="text" name="name" value="{{ old('name', $site->name ?? '') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Location</label>
            <input type="text" name="location" value="{{ old('location', $site->location ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Site Type</label>
            <select name="type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">Select Type</option>
                @foreach ($siteTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $site->type ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Work Type</label>
            <input type="text" name="work_type" value="{{ old('work_type', $site->work_type ?? '') }}" placeholder="Civil / Aluminium / MEP" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Status *</label>
            <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(old('status', $site->status ?? 'planned') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Start Date</label>
            <input type="date" name="start_date" value="{{ old('start_date', isset($site) && $site->start_date ? $site->start_date->format('Y-m-d') : '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">End Date</label>
            <input type="date" name="expected_end_date" value="{{ old('expected_end_date', isset($site) && $site->expected_end_date ? $site->expected_end_date->format('Y-m-d') : '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Estimated Budget *</label>
            <div class="flex items-center gap-2">
                <select name="budget_currency_code" data-budget-currency-select class="h-10 w-28 shrink-0 rounded-lg border border-gray-300 bg-transparent px-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach ($enabledCurrencies as $cc)
                        <option value="{{ $cc->currency->code }}" data-symbol="{{ $cc->currency->symbol }}" data-rate="{{ (float) ($cc->exchange_rate ?: 1) }}" data-default="{{ $cc->is_default ? '1' : '0' }}" @selected($selectedCurrencyCode === $cc->currency->code)>
                            {{ $cc->currency->code }} ({{ $cc->currency->symbol }})
                        </option>
                    @endforeach
                </select>
                <div class="flex flex-1 items-center">
                    <span data-budget-currency-symbol class="inline-flex h-10 items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-2.5 text-sm font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        {{ $currentCurrency?->symbol ?? $selectedCurrencyCode }}
                    </span>
                    <input type="number" step="0.01" min="0" name="estimated_budget" value="{{ old('estimated_budget', $site->estimated_budget ?? 0) }}" required class="h-10 w-full rounded-r-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
            </div>
        </div>
        <div data-budget-rate-wrap class="{{ $budgetIsDefaultCurrency ? 'hidden' : '' }}">
            <label class="mb-1 block text-sm font-medium">Budget rate (1 unit = ? {{ $baseCurrencyCode }})</label>
            <input type="number" step="0.000001" min="0.000001" name="budget_exchange_rate" value="{{ $budgetRate }}" data-budget-rate data-initial-currency="{{ $selectedCurrencyCode }}" data-initial-rate="{{ $budgetRate }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <p class="mt-1 text-xs text-gray-500">Locked when the budget is saved, so later rate changes don't move this site's budget.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 lg:grid-cols-2 dark:border-gray-800">
        <div>
            <label class="mb-1.5 block text-sm font-medium">Customers</label>
            <x-form.multi-select
                name="customer_ids[]"
                label="Assign Customers"
                :options="$customerOptions"
                :selected="$selectedCustomers"
                placeholder="Search active customers..."
                emptyText="No active customers in this company."
            />
        </div>
        <div>
            <label class="mb-1.5 block text-sm font-medium">Supervisors</label>
            <x-form.multi-select
                name="supervisor_ids[]"
                label="Assign Supervisors"
                :options="$supervisorOptions"
                :selected="$selectedSupervisors"
                placeholder="Search company users..."
                emptyText="No active users in this company."
            />
        </div>
    </div>

    <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
        <a href="{{ route('company.sites.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600">
            {{ $isEdit ? 'Update Site' : 'Create Site' }}
        </button>
    </div>
</div>
