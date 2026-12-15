@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="Add Company User" subtitle="Create a user and assign roles, sites, stores, and company memberships.">
        <x-slot:actions>
            <a href="{{ route('company.users.index') }}" class="erp-btn-secondary">Back to Users</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.users.store') }}" class="space-y-6">
        @csrf

        <div class="erp-card grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Password *</label>
                <input type="password" name="password" required class="erp-input" />
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assign Roles ({{ $company->name }}) *</h2>
                <div class="space-y-2">
                    @foreach ($roles as $role)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $role->name }}</span>
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, array_map('intval', old('role_ids', [])))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Company Memberships</h2>
                <div class="space-y-2">
                    @foreach ($companies as $comp)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $comp->name }} <span class="text-xs text-gray-400">({{ $comp->code }})</span></span>
                            <input type="checkbox" name="company_ids[]" value="{{ $comp->id }}" @checked($comp->id === $company->id || in_array($comp->id, array_map('intval', old('company_ids', [])))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Sites</h2>
                <div class="max-h-48 space-y-2 overflow-y-auto">
                    @forelse ($sites as $site)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $site->name }}</span>
                            <input type="checkbox" name="site_ids[]" value="{{ $site->id }}" @checked(in_array($site->id, array_map('intval', old('site_ids', [])))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @empty
                        <p class="text-xs text-gray-400">No sites created yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Stores / Warehouses</h2>
                <div class="max-h-48 space-y-2 overflow-y-auto">
                    @forelse ($warehouses as $warehouse)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $warehouse->name }}</span>
                            <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}" @checked(in_array($warehouse->id, array_map('intval', old('warehouse_ids', [])))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @empty
                        <p class="text-xs text-gray-400">No warehouses created yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('company.users.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Create User</button>
        </div>
    </form>
</div>
@endsection
