@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="{{ $role->name }}" subtitle="Slug: {{ $role->slug }} • Company: {{ $company->name }}">
        <x-slot:actions>
            @if (auth()->user()?->hasPermission('roles.assign_permissions'))
                <a href="{{ route('company.roles.permissions', $role) }}" class="erp-btn-primary">Manage Permissions</a>
            @endif
            @if (auth()->user()?->hasPermission('roles.edit'))
                <a href="{{ route('company.roles.edit', $role) }}" class="erp-btn-secondary">Edit Role</a>
            @endif
            <a href="{{ route('company.roles.index') }}" class="erp-btn-secondary">Back</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="erp-card space-y-4 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Assigned Permissions ({{ $role->permissions->count() }})</h2>
                <x-erp.status-badge :status="$role->status" />
            </div>
            @if ($role->permissions->isEmpty())
                <p class="text-sm text-gray-500">No permissions assigned yet.</p>
            @else
                @php
                    $definitions = \App\Services\Authorization\PermissionCatalogService::definitions();
                    $grouped = $role->permissions->groupBy('module');
                @endphp
                <div class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                    @foreach ($grouped as $module => $perms)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                {{ $definitions[$module]['label'] ?? ucfirst(str_replace('_', ' ', $module)) }}
                            </span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($perms as $perm)
                                    <span class="rounded-md bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                        {{ \App\Services\Authorization\PermissionCatalogService::actionLabel($perm->action) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="erp-card space-y-4">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Assign Users to Role</h2>
            @if (auth()->user()?->hasPermission('roles.edit'))
                <form method="POST" action="{{ route('company.roles.users.sync', $role) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="max-h-80 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                        @forelse ($companyUsers as $member)
                            <label class="flex cursor-pointer items-center justify-between px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                                <div>
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $member->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $member->email }}</div>
                                </div>
                                <input
                                    type="checkbox"
                                    name="user_ids[]"
                                    value="{{ $member->id }}"
                                    @checked(in_array($member->id, $assignedUserIds, true))
                                    class="h-4 w-4 rounded border-gray-300 text-brand-500"
                                />
                            </label>
                        @empty
                            <p class="p-4 text-sm text-gray-500">No active users in this company.</p>
                        @endforelse
                    </div>
                    <button type="submit" class="erp-btn-primary w-full">Save Assigned Users</button>
                </form>
            @else
                <p class="text-sm text-gray-500">{{ count($assignedUserIds) }} user(s) assigned.</p>
            @endif
        </div>
    </div>
</div>
@endsection
