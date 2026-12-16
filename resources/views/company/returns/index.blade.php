@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Returns</h1>
            <p class="text-sm text-gray-500">Manage site returns and store returns with stock restoration.</p>
        </div>
        <a href="{{ route('company.returns.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Return</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.returns.index')" searchPlaceholder="Search order #, site, reason..." :resetUrl="route('company.returns.index')">
        <select name="type" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Types</option>
            <option value="site_return" @selected(request('type') === 'site_return')>Site Return</option>
            <option value="store_return" @selected(request('type') === 'store_return')>Store Return</option>
        </select>
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Sites</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) request('site_id') === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
        <select name="status" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Statuses</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Return #</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium">Order #</th>
                    <th class="px-4 py-3 font-medium">Site</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($returns as $ret)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('company.returns.show', $ret) }}" class="text-brand-600 hover:underline">#{{ $ret->id }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($ret->date) }}</td>
                        <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $ret->type)) }}</td>
                        <td class="px-4 py-3">{{ $ret->order?->order_number ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $ret->site?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $ret->status === 'approved' ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                {{ ucfirst($ret->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :confirmUrl="$ret->status === 'pending' ? route('company.returns.approve', $ret) : null"
                                confirmTitle="Approve Return"
                                :viewUrl="route('company.returns.show', $ret)"
                                :deleteUrl="$ret->status === 'pending' ? route('company.returns.destroy', $ret) : null"
                                :deleteConfirm="'Delete return #' . $ret->id . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No returns found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
</div>
@endsection
