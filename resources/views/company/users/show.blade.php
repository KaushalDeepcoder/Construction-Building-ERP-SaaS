@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-erp.page-header title="{{ $user->name }}" subtitle="{{ $user->email }} • Active Company: {{ $company->name }}">
        <x-slot:actions>
            @if (auth()->user()?->hasPermission('users.edit'))
                <a href="{{ route('company.users.edit', $user) }}" class="erp-btn-primary">Edit User</a>
            @endif
            <a href="{{ route('company.users.index') }}" class="erp-btn-secondary">Back</a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alert-banner />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="erp-card space-y-3">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Roles</h2>
            <div class="flex flex-wrap gap-2">
                @forelse ($userRoles as $role)
                    <x-erp.status-badge status="system" :label="$role->name" />
                @empty
                    <span class="text-sm text-gray-400">No roles assigned.</span>
                @endforelse
            </div>
        </div>

        <div class="erp-card space-y-3">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Sites ({{ $assignedSites->count() }})</h2>
            <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-300">
                @forelse ($assignedSites as $site)
                    <li>{{ $site->name }}</li>
                @empty
                    <li class="text-gray-400">No site restrictions / none assigned.</li>
                @endforelse
            </ul>
        </div>

        <div class="erp-card space-y-3">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assigned Stores ({{ $assignedWarehouses->count() }})</h2>
            <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-300">
                @forelse ($assignedWarehouses as $warehouse)
                    <li>{{ $warehouse->name }}</li>
                @empty
                    <li class="text-gray-400">No store restrictions / none assigned.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="erp-card space-y-3">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Effective Permissions in {{ $company->name }} ({{ $effectivePermissions->count() }})</h2>
        @if ($effectivePermissions->isEmpty())
            <p class="text-sm text-gray-500">No effective permissions granted in this company.</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach ($effectivePermissions as $permSlug)
                    <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $permSlug }}</span>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
