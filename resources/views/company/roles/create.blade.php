@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="Create Role" subtitle="Create a new company role in {{ $company->name }} and assign permissions.">
        <x-slot:actions>
            <a href="{{ route('company.roles.index') }}" class="erp-btn-secondary">Back to Roles</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.roles.store') }}" class="space-y-6">
        @csrf

        <div class="erp-card grid gap-4 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Role Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="erp-input" placeholder="e.g. Project Accountant" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Status</label>
                <select name="status" class="erp-input">
                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Description</label>
                <input type="text" name="description" value="{{ old('description') }}" class="erp-input" placeholder="Optional role description" />
            </div>
        </div>

        <div class="erp-card space-y-4">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Module Permissions</h2>
            @include('company.roles._permission-matrix', [
                'groupedPermissions' => $groupedPermissions,
                'selectedIds' => array_map('intval', old('permissions', [])),
            ])
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('company.roles.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Create Role</button>
        </div>
    </form>
</div>
@endsection
