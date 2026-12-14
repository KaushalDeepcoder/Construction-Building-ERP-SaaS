@extends('layouts.fullscreen-layout')

@section('content')
<div class="min-h-screen bg-gray-50 px-4 py-12 dark:bg-gray-900 sm:px-6 lg:px-8" x-data="{ billing: 'monthly' }">
    <div class="mx-auto max-w-6xl space-y-10">
        <div class="text-center">
            <a href="{{ route('login') }}" class="text-sm font-medium text-brand-500 hover:underline">&larr; Back to Sign In</a>
            <h1 class="mt-3 text-3xl font-bold text-gray-800 dark:text-white/90 sm:text-4xl">Subscription Plans</h1>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Choose a Construction ERP plan tailored to your company size and project volume.</p>

            <div class="mt-6 inline-flex rounded-xl border border-gray-200 bg-white p-1 dark:border-gray-800 dark:bg-gray-800">
                <button type="button" @click="billing = 'monthly'" :class="billing === 'monthly' ? 'bg-brand-500 text-white' : 'text-gray-600 dark:text-gray-300'" class="rounded-lg px-4 py-2 text-sm font-medium transition">Monthly</button>
                <button type="button" @click="billing = 'yearly'" :class="billing === 'yearly' ? 'bg-brand-500 text-white' : 'text-gray-600 dark:text-gray-300'" class="rounded-lg px-4 py-2 text-sm font-medium transition">Yearly</button>
            </div>
        </div>

        @if ($plans->isEmpty())
            <div class="rounded-2xl border border-gray-200 bg-white p-10 text-center text-gray-500 dark:border-gray-800 dark:bg-white/[0.03]">
                No active subscription plans are currently available.
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <div class="flex flex-col justify-between rounded-2xl border {{ $plan->is_featured ? 'border-brand-500 ring-2 ring-brand-500/20' : 'border-gray-200 dark:border-gray-800' }} bg-white p-6 dark:bg-white/[0.03]">
                        <div>
                            <div class="flex items-center justify-between">
                                <h2 class="text-xl font-bold text-gray-800 dark:text-white/90">{{ $plan->name }}</h2>
                                @if ($plan->is_featured)
                                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">Popular</span>
                                @endif
                            </div>
                            @if ($plan->description)
                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $plan->description }}</p>
                            @endif

                            <div class="mt-5">
                                <div x-show="billing === 'monthly'" class="text-3xl font-bold text-gray-900 dark:text-white">
                                    {{ $plan->currency }} {{ number_format((float) $plan->monthly_price, 2) }}
                                    <span class="text-sm font-normal text-gray-500">/ month</span>
                                </div>
                                <div x-show="billing === 'yearly'" x-cloak class="text-3xl font-bold text-gray-900 dark:text-white">
                                    {{ $plan->currency }} {{ number_format((float) $plan->yearly_price, 2) }}
                                    <span class="text-sm font-normal text-gray-500">/ year</span>
                                </div>
                                @if ($plan->trial_days > 0)
                                    <p class="mt-1 text-xs font-medium text-success-600">{{ $plan->trial_days }}-day free trial</p>
                                @endif
                            </div>

                            <ul class="mt-5 space-y-2 border-t border-gray-100 pt-4 text-sm dark:border-gray-800">
                                @foreach ($limitsCatalog as $limitKey => $limitLabel)
                                    @php $val = $plan->getLimit($limitKey); @endphp
                                    <li class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">{{ $limitLabel }}</span>
                                        <span class="font-medium text-gray-800 dark:text-white">{{ $val === -1 ? 'Unlimited' : ($val ?? 'N/A') }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            @if (! empty($plan->features))
                                <ul class="mt-4 space-y-1.5 border-t border-gray-100 pt-4 text-sm text-gray-600 dark:border-gray-800 dark:text-gray-300">
                                    @foreach ($plan->features as $feature)
                                        <li>&bull; {{ $feature }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="mt-6">
                            <a href="{{ route('register', ['plan_id' => $plan->id]) }}" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">
                                Get Started with {{ $plan->name }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                        <tr>
                            <th class="px-5 py-3.5">ERP Module</th>
                            @foreach ($plans as $plan)
                                <th class="px-5 py-3.5 text-center">{{ $plan->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($modulesCatalog as $moduleKey => $moduleLabel)
                            <tr>
                                <td class="px-5 py-3 font-medium text-gray-700 dark:text-gray-300">{{ $moduleLabel }}</td>
                                @foreach ($plans as $plan)
                                    <td class="px-5 py-3 text-center">
                                        @if ($plan->hasModule($moduleKey))
                                            <span class="font-semibold text-success-600">Included</span>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
