@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Company Profile &amp; Settings</h1>
            <p class="mt-1 text-sm text-gray-500">
                Company: {{ $company->name }} ({{ $company->code }}) &bull; Tenant: {{ $tenant->code }}
            </p>
        </div>
        @if ($company->default_currency_code)
            <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                Default Currency: {{ $company->default_currency_code }}
            </span>
        @endif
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

    <form method="POST" action="{{ route('company.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')

        {{-- Section 1: General & Contact --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white/90">Company Information &amp; Contact</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Company Name *</label>
                    <input type="text" name="name" value="{{ old('name', $company->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Contact Email *</label>
                    <input type="email" name="email" value="{{ old('email', $company->email) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $company->phone) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Website</label>
                    <input type="text" name="website" value="{{ old('website', $company->website) }}" placeholder="https://example.com" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Tagline</label>
                    <input type="text" name="tagline" value="{{ old('tagline', $company->tagline) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Document Header Text</label>
                    <input type="text" name="header_text" value="{{ old('header_text', $company->header_text) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Address</label>
                    <textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('address', $company->address) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Section 2: Tax, VAT & Bank Details --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white/90">Tax, VAT &amp; Banking Details</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">TIN / Tax Number</label>
                    <input type="text" name="tin_number" value="{{ old('tin_number', $company->tin_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">VAT Number</label>
                    <input type="text" name="vat_number" value="{{ old('vat_number', $company->vat_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Default VAT %</label>
                    <input type="number" step="0.01" min="0" max="100" name="vat_percent" value="{{ old('vat_percent', $company->vat_percent ?? 15) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Bank Name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $company->bank_name) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Bank Account Name</label>
                    <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $company->bank_account_name) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Account Number</label>
                    <input type="text" name="account_number" value="{{ old('account_number', $company->account_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Bank Branch</label>
                    <input type="text" name="bank_branch" value="{{ old('bank_branch', $company->bank_branch) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div class="sm:col-span-2 flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" name="quotation_api_sites" value="1" @checked(old('quotation_api_sites', $company->quotation_api_sites)) class="rounded border-gray-300" />
                        Enable Quotation API Sites Sync
                    </label>
                </div>
            </div>
        </div>

        {{-- Section 3: Branding & Locale --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white/90">Branding &amp; Regional Preferences</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Company Logo</label>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" class="text-sm" />
                    @if ($company->logo_path)
                        <div class="mt-2 flex items-center gap-3 text-xs text-gray-500">
                            <span>Current: {{ basename($company->logo_path) }}</span>
                            <label class="inline-flex items-center gap-1 text-error-600">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300" />
                                Remove logo
                            </label>
                        </div>
                    @endif
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Brand Primary Color</label>
                    <input type="color" name="primary_color" value="{{ old('primary_color', $company->primary_color ?? $tenant->primary_color ?? '#465fff') }}" class="h-10 w-24 rounded border border-gray-300 p-1" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Timezone *</label>
                    <input type="text" name="timezone" value="{{ old('timezone', $company->timezone ?? $settings['timezone'] ?? 'UTC') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Date Format *</label>
                    <input type="text" name="date_format" value="{{ old('date_format', $company->date_format ?? $settings['date_format'] ?? 'Y-m-d') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save Company Settings</button>
            </div>
        </div>
    </form>

    {{-- Section 4: Multi-Currency Management --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4">
            <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Multi-Currency Management</h2>
            <p class="text-xs text-gray-500">Enable one or more currencies for this company. Changing the default currency does not alter historical transactions.</p>
        </div>

        @if ($availableCurrencies->isNotEmpty())
            <form method="POST" action="{{ route('company.settings.currencies.enable') }}" class="mb-6 grid grid-cols-1 gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-4 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.02]">
                @csrf
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600">Add Currency</label>
                    <select name="currency_id" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Select currency...</option>
                        @foreach ($availableCurrencies as $avail)
                            <option value="{{ $avail->id }}">{{ $avail->code }} &mdash; {{ $avail->name }} ({{ $avail->symbol }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Rate (1 unit = X default)</label>
                    <input type="number" step="0.000001" min="0.000001" name="exchange_rate" value="1" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-900" />
                </div>
                <div class="flex items-end gap-3">
                    <label class="inline-flex items-center gap-1.5 text-xs">
                        <input type="checkbox" name="is_default" value="1" class="rounded border-gray-300" />
                        Default
                    </label>
                    <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Enable</button>
                </div>
            </form>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Currency Name</th>
                        <th class="px-4 py-3">Symbol</th>
                        <th class="px-4 py-3">Decimals</th>
                        <th class="px-4 py-3">Exchange Rate</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($enabledCurrencies as $cc)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $cc->currency->code }}</td>
                            <td class="px-4 py-3">{{ $cc->currency->name }}</td>
                            <td class="px-4 py-3">{{ $cc->currency->symbol }}</td>
                            <td class="px-4 py-3">{{ $cc->currency->decimal_places }}</td>
                            <td class="px-4 py-3">
                                @if ($cc->is_default)
                                    <span class="text-xs text-gray-500">1.000000 (Base)</span>
                                @else
                                    <form method="POST" action="{{ route('company.settings.currencies.rate', $cc->currency_id) }}" class="flex items-center gap-2">
                                        @csrf @method('PATCH')
                                        <input type="number" step="0.000001" min="0.000001" name="exchange_rate" value="{{ (float) $cc->exchange_rate }}" class="h-8 w-28 rounded border border-gray-300 bg-transparent px-2 text-xs dark:border-gray-700" />
                                        <button type="submit" class="rounded border border-gray-300 px-2 py-1 text-xs hover:bg-gray-50 dark:border-gray-700">Save</button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($cc->is_default)
                                    <span class="inline-flex rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-medium text-success-700">Default</span>
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">Enabled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                @if (! $cc->is_default)
                                    <form method="POST" action="{{ route('company.settings.currencies.default', $cc->currency_id) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-brand-500 hover:underline">Set Default</button>
                                    </form>
                                    <form method="POST" action="{{ route('company.settings.currencies.disable', $cc->currency_id) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-error-500 hover:underline">Remove</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
