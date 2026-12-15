@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="Assign Permissions: {{ $role->name }}" subtitle="Configure granular module permissions for {{ $company->name }}. Changes take effect immediately.">
        <x-slot:actions>
            <a href="{{ route('company.roles.show', $role) }}" class="erp-btn-secondary">Back to Role</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.roles.permissions.sync', $role) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="erp-card">
            @include('company.roles._permission-matrix', [
                'groupedPermissions' => $groupedPermissions,
                'selectedIds' => array_map('intval', old('permissions', $role->permissions->pluck('id')->all())),
            ])
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('company.roles.show', $role) }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Save Permissions</button>
        </div>
    </form>
</div>
@endsection
