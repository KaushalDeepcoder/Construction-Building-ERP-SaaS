@extends('layouts.app')

@section('content')
@php
    $activeFilters = collect(['customer_id', 'supervisor_id', 'type'])
        ->filter(fn ($k) => filled(request($k)))->count();
@endphp
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Sites / Projects</h1>
            <p class="text-sm text-gray-500">Manage construction sites, budgets, customers, and supervisors.</p>
        </div>
        <a href="{{ route('company.sites.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-xs transition hover:bg-brand-600">+ Add Site</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.sites.index')" searchPlaceholder="Search name, code, location..." :resetUrl="route('company.sites.index')" :hasAdvanced="true" :activeCount="$activeFilters">
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Statuses</option>
            @foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>

        <x-slot:advanced>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Customer</label>
                <select name="customer_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Customers</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Supervisor</label>
                <select name="supervisor_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Supervisors</option>
                    @foreach ($supervisors as $sup)
                        <option value="{{ $sup->id }}" @selected((string) request('supervisor_id') === (string) $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500">Site Type</label>
                <select name="type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">All Types</option>
                    @foreach ($siteTypes as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:advanced>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50/80 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'code', 'direction' => $sortField === 'code' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800">Code</a></th>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'direction' => $sortField === 'name' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800">Site Name</a></th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'estimated_budget', 'direction' => $sortField === 'estimated_budget' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800">Budget</a></th>
                    <th class="px-4 py-3">Type / Work</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($sites as $site)
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $site->code }}</td>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('company.sites.show', $site) }}" class="text-brand-600 hover:underline">{{ $site->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $site->location ?: '-' }}</td>
                        <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $site->formattedBudget() }}</td>
                        <td class="px-4 py-3 text-xs">
                            <div class="capitalize">{{ $site->type ?: '-' }}</div>
                            <div class="text-gray-400">{{ $site->work_type ?: '' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize {{ $site->status === 'active' ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                {{ str_replace('_', ' ', $site->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :viewUrl="route('company.sites.show', $site)"
                                :editUrl="route('company.sites.edit', $site)"
                                :deleteUrl="route('company.sites.destroy', $site)"
                                deleteConfirm="Delete this site?"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No sites found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $sites->links() }}</div>
</div>
@endsection
