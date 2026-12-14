@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Company Profile &amp; Settings</h1>
        <p class="mt-1 text-sm text-gray-500">Code: {{ $tenant->code }} &bull; Identifier: {{ $tenant->uuid }}</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('company.settings.update') }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Company Name *</label><input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Contact Email *</label><input type="email" name="email" value="{{ old('email', $tenant->email) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Phone</label><input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Tax / GST Number</label><input type="text" name="tax_number" value="{{ old('tax_number', $tenant->tax_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Address Line 1</label><input type="text" name="address_line_1" value="{{ old('address_line_1', $tenant->address_line_1) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Address Line 2</label><input type="text" name="address_line_2" value="{{ old('address_line_2', $tenant->address_line_2) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">City</label><input type="text" name="city" value="{{ old('city', $tenant->city) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">State</label><input type="text" name="state" value="{{ old('state', $tenant->state) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Country</label><input type="text" name="country" value="{{ old('country', $tenant->country) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Postal Code</label><input type="text" name="postal_code" value="{{ old('postal_code', $tenant->postal_code) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Company Logo</label>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm" />
                @if ($tenant->logo_path)
                    <p class="mt-1 text-xs text-gray-500">Current logo: {{ $tenant->logo_path }}</p>
                @endif
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Brand Primary Color</label>
                <input type="color" name="primary_color" value="{{ old('primary_color', $tenant->primary_color ?? '#465fff') }}" class="h-10 w-24 rounded border border-gray-300 p-1" />
            </div>
        </div>

        <hr class="border-gray-200 dark:border-gray-800" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="mb-1 block text-sm font-medium">Currency *</label><input type="text" name="currency" value="{{ old('currency', $settings['currency'] ?? 'USD') }}" maxlength="3" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Timezone *</label><input type="text" name="timezone" value="{{ old('timezone', $settings['timezone'] ?? 'UTC') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Date Format *</label><input type="text" name="date_format" value="{{ old('date_format', $settings['date_format'] ?? 'Y-m-d') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>

        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save Settings</button></div>
    </form>
</div>
@endsection
