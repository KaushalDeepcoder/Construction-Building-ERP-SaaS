@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Companies / Tenants</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage construction companies, status, and admin access.</p>
        </div>
        <a href="{{ route('admin.tenants.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Company</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-800/40 dark:bg-success-500/10 dark:text-success-400">{{ session('status') }}</div>
    @endif
    @error('tenant')
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>
    @enderror

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, code, email..." class="h-10 flex-1 min-w-[200px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <option value="">All Statuses</option>
            @foreach (['pending', 'active', 'suspended', 'deactivated'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-10 rounded-lg bg-gray-800 px-4 text-sm font-medium text-white dark:bg-brand-500">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800 dark:text-gray-400">
                <tr>
                    <th class="px-5 py-3.5">Company</th>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">Plan</th>
                    <th class="px-5 py-3.5">Users</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($tenants as $tenant)
                    <tr>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($tenant->logo_path)
                                    <img src="{{ asset('storage/' . $tenant->logo_path) }}" alt="{{ $tenant->name }}" class="h-9 w-9 rounded-lg border object-cover" />
                                @else
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">{{ strtoupper(substr($tenant->name, 0, 2)) }}</span>
                                @endif
                                <div>
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $tenant->name }}</a>
                                    <div class="text-xs text-gray-500">{{ $tenant->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $tenant->code }}</td>
                        <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $tenant->latestSubscription?->plan?->name ?? 'None' }}</td>
                        <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $tenant->users_count }}</td>
                        <td class="px-5 py-3.5"><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium capitalize text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $tenant->status }}</span></td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route('admin.tenants.show', $tenant) }}" class="text-xs font-medium text-brand-500 hover:underline">View</a>
                            <a href="{{ route('admin.tenants.edit', $tenant) }}" class="text-xs font-medium text-gray-600 hover:underline dark:text-gray-300">Edit</a>
                            <form method="POST" action="{{ route('admin.tenants.destroy', $tenant) }}" class="inline" onsubmit="return confirm('Delete this company?')">@csrf @method('DELETE')<button type="submit" class="text-xs font-medium text-error-500 hover:underline">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No companies found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $tenants->links() }}</div>
</div>
@endsection
