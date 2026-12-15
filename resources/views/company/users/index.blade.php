@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header
        title="Company Users"
        subtitle="Manage users, multi-role assignments, and site/store access for {{ $company->name }}."
    >
        <x-slot:actions>
            @if (auth()->user()?->hasPermission('users.create'))
                <a href="{{ route('company.users.create') }}" class="erp-btn-primary">+ Add User</a>
            @endif
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <x-erp.filter-bar :action="route('company.users.index')" searchPlaceholder="Search name or email...">
        <select name="status" class="erp-input max-w-[160px]">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
        </select>
    </x-erp.filter-bar>

    <x-erp.data-table>
        <x-slot:head>
            <tr>
                <th class="px-5 py-3">User</th>
                <th class="px-5 py-3">Roles</th>
                <th class="px-5 py-3">Sites / Stores</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </x-slot:head>

        @forelse ($users as $u)
            <tr>
                <td class="px-5 py-3">
                    <a href="{{ route('company.users.show', $u) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">{{ $u->name }}</a>
                    <div class="text-xs text-gray-500">{{ $u->email }}</div>
                </td>
                <td class="px-5 py-3">
                    <div class="flex flex-wrap gap-1">
                        @forelse ($u->roles as $r)
                            <x-erp.status-badge status="system" :label="$r->name" />
                        @empty
                            <span class="text-xs text-gray-400">None</span>
                        @endforelse
                    </div>
                </td>
                <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">
                    {{ $u->assignedSites->count() }} site(s) &bull; {{ $u->assignedWarehouses->count() }} store(s)
                </td>
                <td class="px-5 py-3">
                    <x-erp.status-badge :status="$u->status" />
                </td>
                <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                    <a href="{{ route('company.users.show', $u) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">Permissions</a>

                    @if (auth()->user()?->hasPermission('users.edit'))
                        <a href="{{ route('company.users.edit', $u) }}" class="text-xs text-brand-600 hover:underline dark:text-brand-400">Edit</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('company.users.toggle-status', $u) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs text-warning-600 hover:underline">
                                    {{ $u->status === 'active' ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                    @endif

                    @if ($u->id !== auth()->id() && auth()->user()?->hasPermission('users.delete'))
                        <form method="POST" action="{{ route('company.users.destroy', $u) }}" class="inline" data-confirm="Remove {{ $u->name }} from this company?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-error-600 hover:underline">Remove</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <x-erp.empty-state colspan="5" message="No users found in this company." />
        @endforelse
    </x-erp.data-table>

    <x-erp.pagination :paginator="$users" />
</div>
@endsection
