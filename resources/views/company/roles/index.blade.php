@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header
        title="Roles & Permissions"
        subtitle="Manage company-scoped roles and dynamic module permissions for {{ $company->name }}."
    >
        <x-slot:actions>
            @if (auth()->user()?->hasPermission('roles.create'))
                <a href="{{ route('company.roles.create') }}" class="erp-btn-primary">+ Create Role</a>
            @endif
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <x-erp.filter-bar :action="route('company.roles.index')" searchPlaceholder="Search role name or slug...">
        <select name="status" class="erp-input max-w-[160px]">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
    </x-erp.filter-bar>

    <x-erp.data-table>
        <x-slot:head>
            <tr>
                <th class="px-5 py-3">Role</th>
                <th class="px-5 py-3">Type</th>
                <th class="px-5 py-3">Permissions</th>
                <th class="px-5 py-3">Users</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </x-slot:head>

        @forelse ($roles as $role)
            <tr>
                <td class="px-5 py-3">
                    <a href="{{ route('company.roles.show', $role) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">{{ $role->name }}</a>
                    @if ($role->description)
                        <div class="text-xs text-gray-500">{{ $role->description }}</div>
                    @endif
                </td>
                <td class="px-5 py-3">
                    <x-erp.status-badge :status="$role->is_system ? 'system' : 'custom'" :label="$role->is_system ? 'System' : 'Custom'" />
                </td>
                <td class="px-5 py-3">{{ $role->permissions_count }}</td>
                <td class="px-5 py-3">{{ $role->users_count }}</td>
                <td class="px-5 py-3">
                    <x-erp.status-badge :status="$role->status" />
                </td>
                <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                    <a href="{{ route('company.roles.show', $role) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">View</a>

                    @if (auth()->user()?->hasPermission('roles.assign_permissions'))
                        <a href="{{ route('company.roles.permissions', $role) }}" class="text-xs text-brand-600 hover:underline dark:text-brand-400">Permissions</a>
                    @endif

                    @if (auth()->user()?->hasPermission('roles.edit'))
                        <a href="{{ route('company.roles.edit', $role) }}" class="text-xs text-brand-600 hover:underline dark:text-brand-400">Edit</a>
                        @if (! $role->is_system)
                            <form method="POST" action="{{ route('company.roles.toggle-status', $role) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs text-warning-600 hover:underline">
                                    {{ ($role->status?->value ?? $role->status) === 'active' ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                    @endif

                    @if (auth()->user()?->hasPermission('roles.create'))
                        <form method="POST" action="{{ route('company.roles.duplicate', $role) }}" class="inline">
                            @csrf
                            <button type="submit" class="text-xs text-gray-600 hover:underline dark:text-gray-300">Duplicate</button>
                        </form>
                    @endif

                    @if (! $role->is_system && auth()->user()?->hasPermission('roles.delete'))
                        <form method="POST" action="{{ route('company.roles.destroy', $role) }}" class="inline" data-confirm="Delete role {{ $role->name }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-error-600 hover:underline">Delete</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <x-erp.empty-state colspan="6" message="No roles found for this company." />
        @endforelse
    </x-erp.data-table>

    <x-erp.pagination :paginator="$roles" />
</div>
@endsection
