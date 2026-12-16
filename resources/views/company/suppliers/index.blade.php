@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Supplier Management</h1>
            <p class="text-sm text-gray-500">Manage suppliers, types, contact details, and status.</p>
        </div>
        <a href="{{ route('company.suppliers.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add New Supplier</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('company.suppliers.index') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="sm:col-span-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search suppliers by name, email, phone, TIN..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <select name="supplier_type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Types</option>
                @foreach ($supplierTypes as $type)
                    <option value="{{ $type }}" @selected(request('supplier_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div>
            <select name="per_page" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                @foreach ([10, 15, 25, 50] as $size)
                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Filter</button>
            <a href="{{ route('company.suppliers.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3 text-center">S.No</th>
                    <th class="px-5 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'direction' => $sortField === 'created_at' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800 dark:hover:text-gray-200">
                            Date @if($sortField === 'created_at') {{ $sortDir === 'asc' ? '↑' : '↓' }} @endif
                        </a>
                    </th>
                    <th class="px-5 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'direction' => $sortField === 'name' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800 dark:hover:text-gray-200">
                            Name @if($sortField === 'name') {{ $sortDir === 'asc' ? '↑' : '↓' }} @endif
                        </a>
                    </th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'email', 'direction' => $sortField === 'email' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800 dark:hover:text-gray-200">
                            Email @if($sortField === 'email') {{ $sortDir === 'asc' ? '↑' : '↓' }} @endif
                        </a>
                    </th>
                    <th class="px-5 py-3">Phone</th>
                    <th class="px-5 py-3 text-center">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($suppliers as $s)
                    @php
                        $typeBadgeClass = match ($s->supplier_type) {
                            'LPO Supplier' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                            'Overseas Supplier' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                            default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                        };
                    @endphp
                    <tr>
                        <td class="px-5 py-3 text-center text-xs text-gray-500">{{ ($suppliers->firstItem() ?? 0) + $loop->index }}</td>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $s->created_at ? $s->created_at->format('d/m/Y') : 'N/A' }}</td>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.suppliers.show', $s) }}" class="text-brand-600 hover:underline">{{ $s->name }}</a>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-medium {{ $typeBadgeClass }}">
                                {{ $s->supplier_type ?? 'General Supplier' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $s->email ?: 'N/A' }}</td>
                        <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $s->phone ?: 'N/A' }}</td>
                        <td class="px-5 py-3 text-center">
                            <form method="POST" action="{{ route('company.suppliers.toggle-status', $s) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $s->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $s->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route('company.suppliers.show', $s) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">View</a>
                            <a href="{{ route('company.suppliers.edit', $s) }}" class="text-xs text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('company.suppliers.destroy', $s) }}" class="inline" data-confirm="Delete supplier '{{ $s->name }}'?">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-error-500 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-8 text-center text-gray-500">No suppliers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $suppliers->links() }}</div>
</div>
@endsection
