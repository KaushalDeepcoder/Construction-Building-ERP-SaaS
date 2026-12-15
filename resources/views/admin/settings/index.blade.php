@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Platform Settings</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')

        <div class="flex items-center gap-4">
            @if (! empty($settings['platform_logo']))
                <img src="{{ asset('storage/' . $settings['platform_logo']) }}" alt="Platform Logo" class="h-14 w-14 rounded-xl border object-cover" />
            @endif
            <div class="flex-1">
                <label class="mb-1 block text-sm font-medium">Platform Logo (JPG, PNG, WEBP, max 2MB)</label>
                <input type="file" name="platform_logo" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-500" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Platform Name *</label><input type="text" name="platform_name" value="{{ old('platform_name', $settings['platform_name']) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Support Email *</label><input type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Contact Phone</label><input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone']) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Timezone</label><input type="text" name="timezone" value="{{ old('timezone', $settings['timezone']) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Default Currency *</label><input type="text" name="default_currency" value="{{ old('default_currency', $settings['default_currency']) }}" maxlength="3" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Invoice Prefix *</label><input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings['invoice_prefix']) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Tax Rate (%) *</label><input type="number" step="0.01" name="tax_rate" value="{{ old('tax_rate', $settings['tax_rate']) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Default Trial Days *</label><input type="number" name="default_trial_days" value="{{ old('default_trial_days', $settings['default_trial_days']) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>

        <div><label class="mb-1 block text-sm font-medium">Contact Address</label><textarea name="contact_address" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('contact_address', $settings['contact_address']) }}</textarea></div>

        <div class="flex flex-wrap gap-6">
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="notify_on_payment" value="1" @checked($settings['notify_on_payment'] === '1') /> Email/Notify on Payment</label>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="notify_on_ticket" value="1" @checked($settings['notify_on_ticket'] === '1') /> Email/Notify on Support Ticket</label>
        </div>

        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save Settings</button></div>
    </form>
</div>
@endsection
