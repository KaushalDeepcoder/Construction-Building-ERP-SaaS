@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="Edit User: {{ $user->name }}" subtitle="Update profile, roles, sites, stores, and company memberships.">
        <x-slot:actions>
            <a href="{{ route('company.users.show', $user) }}" class="erp-btn-secondary">View Permissions</a>
            <a href="{{ route('company.users.index') }}" class="erp-btn-secondary">Back</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.users.update', $user) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="erp-card grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Email *</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Status *</label>
                <select name="status" class="erp-input">
                    <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option>
                    <option value="suspended" @selected(old('status', $user->status) === 'suspended')>Suspended</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">New Password (leave blank to keep current)</label>
                <input type="password" name="password" class="erp-input max-w-md" />
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assign Roles ({{ $company->name }}) *</h2>
                <div class="space-y-2">
                    @foreach ($roles as $role)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $role->name }}</span>
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, array_map('intval', old('role_ids', $selectedRoleIds)))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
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
                            <input type="checkbox" name="company_ids[]" value="{{ $comp->id }}" @checked(in_array($comp->id, array_map('intval', old('company_ids', $selectedCompanyIds)))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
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
                            <input type="checkbox" name="site_ids[]" value="{{ $site->id }}" @checked(in_array($site->id, array_map('intval', old('site_ids', $selectedSiteIds)))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @empty
                        <p class="text-xs text-gray-400">No sites available.</p>
                    @endforelse
                </div>
            </div>

            <div class="erp-card space-y-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Stores / Warehouses</h2>
                <div class="max-h-48 space-y-2 overflow-y-auto">
                    @forelse ($warehouses as $warehouse)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                            <span>{{ $warehouse->name }}</span>
                            <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}" @checked(in_array($warehouse->id, array_map('intval', old('warehouse_ids', $selectedWarehouseIds)))) class="h-4 w-4 rounded border-gray-300 text-brand-500" />
                        </label>
                    @empty
                        <p class="text-xs text-gray-400">No warehouses available.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('company.users.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Update User</button>
        </div>
    </form>
</div>
@endsection
