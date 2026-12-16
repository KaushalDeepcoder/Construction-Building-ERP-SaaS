@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold">Sites / Projects</h1>
        <a href="{{ route('company.sites.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Add Site</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('company.sites.index') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, code, location..." class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="customer_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Customers</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="supervisor_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Supervisors</option>
            @foreach ($supervisors as $sup)
                <option value="{{ $sup->id }}" @selected((string) request('supervisor_id') === (string) $sup->id)>{{ $sup->name }}</option>
            @endforeach
        </select>
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Statuses</option>
            @foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <select name="type" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Types</option>
            @foreach ($siteTypes as $value => $label)
                <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="work_type" value="{{ request('work_type') }}" placeholder="Work type..." class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="date" name="start_date_from" value="{{ request('start_date_from') }}" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <div class="flex items-center gap-2">
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Filter</button>
            <a href="{{ route('company.sites.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'code', 'direction' => $sortField === 'code' && $sortDir === 'asc' ? 'desc' : 'asc']) }}">Code</a></th>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'direction' => $sortField === 'name' && $sortDir === 'asc' ? 'desc' : 'asc']) }}">Site Name</a></th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Customers</th>
                    <th class="px-4 py-3">Supervisors</th>
                    <th class="px-4 py-3"><a href="{{ request()->fullUrlWithQuery(['sort' => 'estimated_budget', 'direction' => $sortField === 'estimated_budget' && $sortDir === 'asc' ? 'desc' : 'asc']) }}">Budget</a></th>
                    <th class="px-4 py-3">Type / Work</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($sites as $site)
                    @php
                        $customerNames = $site->customers->pluck('name')->all();
                        if (empty($customerNames) && $site->customer) {
                            $customerNames = [$site->customer->name];
                        }
                        $supervisorNames = $site->managers->pluck('name')->all();
                        if (empty($supervisorNames) && $site->manager) {
                            $supervisorNames = [$site->manager->name];
                        }
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $site->code }}</td>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('company.sites.show', $site) }}" class="text-brand-600 hover:underline">{{ $site->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $site->location ?: '-' }}</td>
                        <td class="px-4 py-3 text-xs">
                            @forelse ($customerNames as $cName)
                                <span class="mr-1 inline-block rounded bg-gray-100 px-2 py-0.5 dark:bg-gray-800">{{ $cName }}</span>
                            @empty
                                <span class="text-gray-400">-</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @forelse ($supervisorNames as $sName)
                                <span class="mr-1 inline-block rounded bg-brand-50 px-2 py-0.5 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $sName }}</span>
                            @empty
                                <span class="text-gray-400">-</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $site->formattedBudget() }}</td>
                        <td class="px-4 py-3 text-xs">
                            <div class="capitalize">{{ $site->type ?: '-' }}</div>
                            <div class="text-gray-400">{{ $site->work_type ?: '' }}</div>
                        </td>
                        <td class="px-4 py-3 capitalize text-xs">{{ str_replace('_', ' ', $site->status) }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('company.sites.show', $site) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">View</a>
                            <a href="{{ route('company.sites.edit', $site) }}" class="text-xs text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('company.sites.destroy', $site) }}" class="inline" data-confirm="Delete this site?">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-error-500 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-5 py-8 text-center text-gray-500">No sites found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $sites->links() }}</div>
</div>
@endsection
