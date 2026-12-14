@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">{{ $tenant->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $tenant->code }} &bull; {{ $tenant->email }} &bull; Status: <span class="font-medium capitalize">{{ $tenant->status }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.tenants.edit', $tenant) }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium dark:border-gray-700 dark:text-gray-200">Edit</a>
            @if ($tenant->status !== 'active')
                <form method="POST" action="{{ route('admin.tenants.status', $tenant) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="active" /><button type="submit" class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white">Activate</button></form>
            @endif
            @if ($tenant->status !== 'suspended')
                <form method="POST" action="{{ route('admin.tenants.status', $tenant) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="suspended" /><button type="submit" class="rounded-lg bg-warning-600 px-4 py-2 text-sm font-medium text-white">Suspend</button></form>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white">Users ({{ $tenant->users->count() }})</h3>
            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
                @forelse ($tenant->users as $u)
                    <li class="flex justify-between py-2">
                        <span>{{ $u->name }} ({{ $u->email }})</span>
                        <span class="capitalize text-gray-500">{{ $u->status }}</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-500">No users yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white">Subscriptions ({{ $tenant->subscriptions->count() }})</h3>
            <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
                @forelse ($tenant->subscriptions as $sub)
                    <li class="flex justify-between py-2">
                        <a href="{{ route('admin.subscriptions.show', $sub) }}" class="text-brand-500 hover:underline">{{ $sub->plan?->name }} ({{ $sub->billing_cycle }})</a>
                        <span class="capitalize text-gray-500">{{ $sub->status }}</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-500">No subscriptions yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
