@extends('layouts.fullscreen-layout')

@section('content')
@php
    $brandedTenant = app(\App\Services\DomainContext::class)->getSingleBrandingTenant();
@endphp
<div class="relative flex min-h-screen w-full flex-col justify-center bg-white p-6 dark:bg-gray-900 sm:p-0">
    <div class="relative flex w-full flex-1 flex-col justify-center lg:flex-row">
        <div class="flex w-full flex-1 flex-col justify-center lg:w-1/2">
            <div class="mx-auto flex w-full max-w-md flex-col justify-center">
                <div class="mb-8">
                    <a href="{{ url('/') }}" class="mb-6 inline-block">
                        @if ($brandedTenant && $brandedTenant->logo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($brandedTenant->logo_path) }}" alt="{{ $brandedTenant->name }}" class="h-10 w-auto" />
                        @else
                            <img class="dark:hidden" src="/assets/images/logo/logo.svg" alt="Construction ERP" width="160" height="40" />
                            <img class="hidden dark:block" src="/assets/images/logo/logo-dark.svg" alt="Construction ERP" width="160" height="40" />
                        @endif
                    </a>
                    <h1 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90 sm:text-3xl">
                        {{ $brandedTenant ? $brandedTenant->name : 'Sign In' }}
                    </h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $brandedTenant ? 'Sign in to access your company ERP workspace.' : 'Enter your email and password to access your Construction ERP workspace.' }}
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-800/40 dark:bg-success-500/10 dark:text-success-400">
                        {{ session('status') }}
                    </div>
                @endif

                @error('subscription')
                    <div class="mb-5 rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-800/40 dark:bg-error-500/10 dark:text-error-400">
                        {{ $message }}
                    </div>
                @enderror

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Email <span class="text-error-500">*</span>
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="name@company.com"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                        />
                        @error('email')
                            <p class="mt-1.5 text-xs text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Password <span class="text-error-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pl-4 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                            >
                                <span x-text="showPassword ? 'Hide' : 'Show'"></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between">
                        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input
                                id="remember_me"
                                name="remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900"
                            />
                            <span>Keep me logged in</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-500 hover:text-brand-600 dark:text-brand-400">
                                Forgot password?
                            </a>
                        @endif
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20"
                    >
                        Sign In
                    </button>

                    @if (Route::has('register'))
                        <p class="text-center text-sm text-gray-500 dark:text-gray-400">
                            New company?
                            <a href="{{ route('register') }}" class="font-medium text-brand-500 hover:underline">Register workspace</a>
                        </p>
                    @endif
                </form>
            </div>
        </div>

        <div class="relative hidden w-full items-center justify-center bg-brand-950 dark:bg-white/5 lg:grid lg:w-1/2">
            <div class="relative z-10 flex max-w-md flex-col items-center px-8 text-center">
                <div class="mb-4 inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90">
                    {{ \App\Models\PlatformSetting::getValue('general', 'platform_name', config('app.name', 'Construction Building ERP SaaS')) }}
                </div>
                <h2 class="mb-3 text-2xl font-bold text-white">
                    Manage Sites, Inventory &amp; Accounts in One Place
                </h2>
                <p class="text-sm leading-relaxed text-gray-300">
                    Multi-tenant construction management with site budgets, warehouse stock control, supplier &amp; customer ledgers, and real-time P&amp;L reporting.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
