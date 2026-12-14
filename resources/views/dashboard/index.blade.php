@extends('layouts.app')

@section('content')

<div class="mx-auto max-w-screen-2xl p-4 md:p-6">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
            {{ $panelTitle ?? 'Construction ERP Dashboard' }}
        </h1>

        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            {{ $panelSubtitle ?? 'Welcome to your Construction ERP SaaS application.' }}
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Companies</p>
            <h2 class="mt-3 text-3xl font-bold text-gray-800 dark:text-white">0</h2>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Active Subscriptions</p>
            <h2 class="mt-3 text-3xl font-bold text-gray-800 dark:text-white">0</h2>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Sites</p>
            <h2 class="mt-3 text-3xl font-bold text-gray-800 dark:text-white">0</h2>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Users</p>
            <h2 class="mt-3 text-3xl font-bold text-gray-800 dark:text-white">0</h2>
        </div>

    </div>

    <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
            Getting Started
        </h3>

        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Your Construction ERP SaaS dashboard is ready.
            SaaS modules and ERP functionality will be integrated step by step.
        </p>
    </div>

</div>

@endsection
