@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $customer->name }}</h1>
            <p class="text-sm text-gray-500">Status: {{ $customer->is_active ? 'Active' : 'Inactive' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('company.customers.edit', $customer) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit Customer</a>
            <a href="{{ route('company.customers.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Email</span><p class="font-medium">{{ $customer->email ?: '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Phone</span><p class="font-medium">{{ $customer->phone ?: '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Current Balance</span><p class="font-medium">{{ \App\Support\Money::format($customer->current_balance) }}</p></div>
        <div class="sm:col-span-2"><span class="text-xs text-gray-500">Address</span><p class="font-medium">{{ $customer->address ?: '-' }}</p></div>
        <div class="sm:col-span-2"><span class="text-xs text-gray-500">Notes</span><p class="text-sm text-gray-700 dark:text-gray-300">{{ $customer->notes ?: '-' }}</p></div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <h2 class="mb-4 text-base font-semibold">Assigned Sites ({{ $customer->sites->count() }})</h2>
        @if ($customer->sites->isEmpty())
            <p class="text-sm text-gray-500">No sites assigned to this customer yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                        <tr>
                            <th class="px-4 py-2">Code</th>
                            <th class="px-4 py-2">Site Name</th>
                            <th class="px-4 py-2">Location</th>
                            <th class="px-4 py-2">Budget</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($customer->sites as $site)
                            <tr>
                                <td class="px-4 py-2 font-mono text-xs">{{ $site->code }}</td>
                                <td class="px-4 py-2 font-medium">
                                    <a href="{{ route('company.sites.show', $site) }}" class="text-brand-600 hover:underline">{{ $site->name }}</a>
                                </td>
                                <td class="px-4 py-2">{{ $site->location ?: '-' }}</td>
                                <td class="px-4 py-2">{{ $site->formattedBudget() }}</td>
                                <td class="px-4 py-2 capitalize">{{ str_replace('_', ' ', $site->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
