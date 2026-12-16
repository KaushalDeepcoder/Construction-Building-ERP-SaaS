@props([
    'action',
    'searchPlaceholder' => 'Search...',
    'resetUrl' => null,
    'hasAdvanced' => false,
    'activeCount' => 0,
])

@php
    $hasFilters = trim((string) $slot) !== '' || ($hasAdvanced && isset($advanced));
    $totalActive = $activeCount + (collect(request()->except(['search', 'page', 'sort', 'direction']))->filter(fn ($v) => filled($v))->count());
    $displayCount = $activeCount > 0 ? $activeCount : $totalActive;
@endphp

<form method="GET" action="{{ $action }}"
    class="rounded-2xl border border-gray-200 bg-white p-3.5 shadow-xs dark:border-gray-800 dark:bg-white/[0.03]"
    x-data="{ open: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        {{-- Left: Compact Search Input --}}
        <div class="relative w-full sm:w-80">
            <svg class="pointer-events-none absolute top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" style="left: 0.875rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ $searchPlaceholder }}"
                style="padding-left: 2.5rem; padding-right: {{ request('search') ? '2.25rem' : '0.875rem' }};"
                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white/90" />
            @if (request('search') && $resetUrl)
                <a href="{{ $resetUrl }}" title="Clear search"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </a>
            @endif
        </div>

        {{-- Right: Filter Dropdown + Optional Action --}}
        <div class="flex items-center gap-2">
            @if ($hasFilters)
                <div class="relative" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 text-sm font-medium text-gray-700 shadow-2xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                        <svg class="h-4 w-4 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" />
                        </svg>
                        <span>Filter</span>
                        @if ($displayCount > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-500 px-1.5 text-[11px] font-semibold text-white">{{ $displayCount }}</span>
                        @endif
                        <svg class="h-3.5 w-3.5 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                        class="absolute right-0 z-30 mt-2 w-80 rounded-xl border border-gray-200 bg-white p-4 shadow-xl sm:w-96 dark:border-gray-700 dark:bg-gray-900">
                        <div class="mb-3 flex items-center justify-between border-b border-gray-100 pb-2 dark:border-gray-800">
                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Filters</span>
                            @if ($resetUrl)
                                <a href="{{ $resetUrl }}" class="text-xs font-medium text-brand-500 hover:underline">Reset all</a>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-3 [&>select]:w-full [&>input]:w-full">
                            {{ $slot }}
                            @if ($hasAdvanced && isset($advanced))
                                {{ $advanced }}
                            @endif
                        </div>

                        <div class="mt-4 flex items-center justify-end gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                            @if ($resetUrl)
                                <a href="{{ $resetUrl }}" class="inline-flex h-9 items-center rounded-lg border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
                            @endif
                            <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-brand-500 px-4 text-xs font-medium text-white hover:bg-brand-600">Apply Filters</button>
                        </div>
                    </div>
                </div>
            @endif

            @if ($resetUrl && ($displayCount > 0 || filled(request('search'))))
                <a href="{{ $resetUrl }}" title="Reset"
                    class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    Reset
                </a>
            @endif
        </div>
    </div>
</form>
