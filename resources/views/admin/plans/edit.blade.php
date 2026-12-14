@extends('layouts.app')

@section('content')
@php
    $availableModules = config('saas.modules', []);
    $enabledModules = $plan->modules->where('is_enabled', true)->pluck('module_key')->all();
@endphp
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Edit Plan: {{ $plan->name }}</h1>
        <a href="{{ route('admin.plans.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Plan Name *</label><input type="text" name="name" value="{{ old('name', $plan->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Currency *</label><input type="text" name="currency" value="{{ old('currency', $plan->currency) }}" maxlength="3" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Monthly Price *</label><input type="number" step="0.01" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Yearly Price *</label><input type="number" step="0.01" name="yearly_price" value="{{ old('yearly_price', $plan->yearly_price) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Trial Days *</label><input type="number" name="trial_days" value="{{ old('trial_days', $plan->trial_days) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Display Order *</label><input type="number" name="display_order" value="{{ old('display_order', $plan->display_order) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Max Users *</label><input type="number" name="max_users" value="{{ old('max_users', $plan->getLimit('max_users') ?? 10) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Max Sites *</label><input type="number" name="max_sites" value="{{ old('max_sites', $plan->getLimit('max_sites') ?? 5) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Storage MB *</label><input type="number" name="storage_mb" value="{{ old('storage_mb', $plan->getLimit('storage_mb') ?? 2048) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>

        <div><label class="mb-1 block text-sm font-medium">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description', $plan->description) }}</textarea></div>

        <div>
            <label class="mb-2 block text-sm font-medium">Included Modules</label>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ($availableModules as $key => $label)
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, $enabledModules, true)) class="rounded border-gray-300 text-brand-500" />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div><label class="mb-1 block text-sm font-medium">Features (one per line)</label><textarea name="features_text" rows="3" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('features_text', implode("\n", $plan->features ?? [])) }}</textarea></div>

        <div class="flex gap-6">
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active) /> Active</label>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked($plan->is_featured) /> Featured</label>
        </div>

        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save Plan</button></div>
    </form>
</div>
@endsection
