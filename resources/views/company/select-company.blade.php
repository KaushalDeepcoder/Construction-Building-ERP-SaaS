@extends('layouts.fullscreen-layout')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-gray-50 p-6 dark:bg-gray-900">
    <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-8 shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Select Company Workspace</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Choose which authorized company you want to access on this domain.</p>
        </div>

        <div class="space-y-3">
            @foreach ($tenants as $tenant)
                <form method="POST" action="{{ route('company.select.store') }}">
                    @csrf
                    <input type="hidden" name="tenant_id" value="{{ $tenant->id }}" />
                    <button type="submit" class="flex w-full items-center justify-between rounded-xl border border-gray-200 p-4 text-left transition hover:border-brand-500 hover:bg-brand-50/40 dark:border-gray-800 dark:hover:border-brand-400">
                        <div>
                            <div class="font-semibold text-gray-800 dark:text-white/90">{{ $tenant->name }}</div>
                            <div class="text-xs text-gray-500">{{ $tenant->code }} &bull; {{ $tenant->email }}</div>
                        </div>
                        <span class="text-sm font-medium text-brand-500">Open &rarr;</span>
                    </button>
                </form>
            @endforeach
        </div>

        <div class="mt-6 border-t border-gray-100 pt-4 text-center dark:border-gray-800">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-gray-500 hover:text-error-500">Sign Out</button>
            </form>
        </div>
    </div>
</div>
@endsection
