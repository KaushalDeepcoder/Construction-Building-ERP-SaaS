@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Add Domain</h1><a href="{{ route('admin.domains.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    @error('status')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('admin.domains.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div><label class="mb-1 block text-sm font-medium">Domain Hostname *</label><input type="text" name="domain" value="{{ old('domain') }}" required placeholder="erp.example.com" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />@error('domain')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror</div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="mb-1 block text-sm font-medium">Type *</label><select name="type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="shared">Shared</option><option value="custom">Custom</option></select></div>
            <div><label class="mb-1 block text-sm font-medium">SSL Status *</label><select name="ssl_status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="none">None</option><option value="pending">Pending</option><option value="active">Active</option><option value="failed">Failed</option></select></div>
            <div><label class="mb-1 block text-sm font-medium">Status *</label><select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="pending">Pending</option><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Assign Companies (Optional)</label>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach ($tenants as $t)
                    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="tenant_ids[]" value="{{ $t->id }}" /> {{ $t->name }}</label>
                @endforeach
            </div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Create Domain</button></div>
    </form>
</div>
@endsection
