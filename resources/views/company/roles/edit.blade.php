@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="Edit Role: {{ $role->name }}" subtitle="Update role details and permissions for {{ $company->name }}.">
        <x-slot:actions>
            <a href="{{ route('company.roles.show', $role) }}" class="erp-btn-secondary">Back to Role</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.roles.update', $role) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="erp-card grid gap-4 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Role Name *</label>
                <input type="text" name="name" value="{{ old('name', $role->name) }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Status</label>
                <select name="status" class="erp-input" @disabled($role->is_system)>
                    <option value="active" @selected(old('status', $role->status?->value ?? $role->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $role->status?->value ?? $role->status) === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Description</label>
                <input type="text" name="description" value="{{ old('description', $role->description) }}" class="erp-input" />
            </div>
        </div>

        <div class="erp-card space-y-4">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Module Permissions</h2>
            @include('company.roles._permission-matrix', [
                'groupedPermissions' => $groupedPermissions,
                'selectedIds' => array_map('intval', old('permissions', $role->permissions->pluck('id')->all())),
            ])
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('company.roles.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Save Role</button>
        </div>
    </form>
</div>
@endsection
