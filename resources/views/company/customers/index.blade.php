@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold">Customers</h1>
        <a href="{{ route('company.customers.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Add Customer</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('company.customers.index') }}" class="grid grid-cols-1 gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="sm:col-span-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone..." class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <div>
            <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">Filter</button>
            <a href="{{ route('company.customers.index') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'direction' => $sortField === 'name' && $sortDir === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-800">Name</a>
                    </th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">Sites</th>
                    <th class="px-5 py-3">Balance</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($customers as $c)
                    <tr>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.customers.show', $c) }}" class="text-brand-600 hover:underline">{{ $c->name }}</a>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">
                            <div>{{ $c->phone ?? '-' }}</div>
                            <div class="text-gray-400">{{ $c->email ?? '' }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $c->sites_count ?? 0 }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($c->current_balance) }}</td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('company.customers.toggle-status', $c) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $c->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route('company.customers.show', $c) }}" class="text-xs text-gray-600 hover:underline dark:text-gray-300">View</a>
                            <a href="{{ route('company.customers.edit', $c) }}" class="text-xs text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('company.customers.destroy', $c) }}" class="inline" data-confirm="Delete this customer?">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-error-500 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $customers->links() }}</div>
</div>
@endsection
