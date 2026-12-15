@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $domain->domain }}</h1>
            <p class="text-sm text-gray-500">Type: {{ ucfirst($domain->type) }} &bull; Verified: {{ $domain->is_verified ? 'Yes' : 'No' }} &bull; Status: {{ ucfirst($domain->status) }}</p>
        </div>
        @if (! $domain->is_verified)
            <form method="POST" action="{{ route('admin.domains.verify', $domain) }}">@csrf<button type="submit" class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white">Verify Ownership</button></form>
        @endif
    </div>

    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    @error('status')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror

    <div class="rounded-2xl border border-gray-200 bg-white p-5 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <p><strong>DNS TXT Verification Record:</strong> <code>_erp-verify.{{ $domain->domain }}</code> &rarr; <code>{{ $domain->verification_token }}</code></p>
        <form method="POST" action="{{ route('admin.domains.update', $domain) }}" class="mt-4 flex flex-wrap gap-3">
            @csrf @method('PUT')
            <select name="type" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="shared" @selected($domain->type === 'shared')>Shared</option><option value="custom" @selected($domain->type === 'custom')>Custom</option></select>
            <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach (['pending', 'active', 'inactive', 'suspended'] as $st)<option value="{{ $st }}" @selected($domain->status === $st)>Status: {{ ucfirst($st) }}</option>@endforeach</select>
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Update Domain</button>
        </form>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 space-y-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="font-semibold">Assigned Companies ({{ $domain->tenants->count() }})</h3>
        <form method="POST" action="{{ route('admin.domains.attach-tenant', $domain) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <select name="tenant_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($availableTenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1" /> Set Primary</label>
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Assign Company</button>
        </form>
        <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
            @foreach ($domain->tenants as $t)
                <li class="flex justify-between py-2">
                    <span>{{ $t->name }} @if ($t->pivot->is_primary) <span class="text-xs text-brand-500">(Primary)</span> @endif</span>
                    <form method="POST" action="{{ route('admin.domains.detach-tenant', [$domain, $t]) }}">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Remove</button></form>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 space-y-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="font-semibold">Assigned Operating Companies ({{ $domain->companies->count() }})</h3>
        <form method="POST" action="{{ route('admin.domains.attach-company', $domain) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <select name="company_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($availableCompanies as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->tenant?->name }})</option>@endforeach</select>
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_primary" value="1" /> Set Primary</label>
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Assign Operating Company</button>
        </form>
        <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
            @foreach ($domain->companies as $c)
                <li class="flex justify-between py-2">
                    <span>{{ $c->name }} <span class="text-xs text-gray-400">({{ $c->tenant?->name }})</span></span>
                    <form method="POST" action="{{ route('admin.domains.detach-company', [$domain, $c]) }}">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Remove</button></form>
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
