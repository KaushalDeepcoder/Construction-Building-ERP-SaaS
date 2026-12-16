@props([
    'name',
    'label',
    'options' => [],
    'selected' => [],
    'placeholder' => 'Search...',
    'emptyText' => 'No options available.',
])

@php
    $selectedIds = collect(old(str_replace('[]', '', $name), $selected))
        ->map(fn ($v) => (string) $v)
        ->all();
    $totalCount = count($options);
@endphp

<div data-multi-select class="relative">
    <button
        type="button"
        data-ms-toggle
        class="flex min-h-10 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-left text-sm transition hover:border-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900"
    >
        <div data-ms-chips class="flex flex-1 flex-wrap items-center gap-1.5">
            <span data-ms-placeholder class="text-gray-400 {{ count($selectedIds) > 0 ? 'hidden' : '' }}">{{ $label }}</span>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <span data-ms-count class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                {{ count($selectedIds) }} selected
            </span>
            <svg class="h-4 w-4 text-gray-400 transition-transform" data-ms-chevron viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </div>
    </button>

    <div data-ms-panel class="hidden absolute z-30 mt-1.5 w-full rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
        <div class="border-b border-gray-200 p-2 dark:border-gray-700">
            <input
                type="text"
                data-ms-search
                placeholder="{{ $placeholder }}"
                class="h-9 w-full rounded-lg border border-gray-200 bg-transparent px-3 text-sm focus:border-brand-500 focus:outline-none dark:border-gray-700"
            />
            <div class="mt-1.5 flex items-center justify-between px-1 text-xs text-gray-500">
                <span data-ms-summary>{{ $totalCount }} total</span>
                <button type="button" data-ms-clear class="font-medium text-error-600 hover:underline">Clear all</button>
            </div>
        </div>

        <div class="max-h-56 overflow-y-auto p-1.5 space-y-0.5">
            @forelse ($options as $option)
                @php
                    $optValue = (string) ($option['value'] ?? $option['id'] ?? '');
                    $optLabel = (string) ($option['label'] ?? $option['name'] ?? $optValue);
                @endphp
                <label
                    data-ms-item
                    data-ms-label="{{ $optLabel }}"
                    class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm hover:bg-gray-50 dark:hover:bg-white/[0.05]"
                >
                    <input
                        type="checkbox"
                        name="{{ $name }}"
                        value="{{ $optValue }}"
                        data-label="{{ $optLabel }}"
                        @checked(in_array($optValue, $selectedIds, true))
                        class="rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                    />
                    <span class="truncate text-gray-700 dark:text-gray-200">{{ $optLabel }}</span>
                </label>
            @empty
                <p class="px-3 py-4 text-center text-xs text-gray-500">{{ $emptyText }}</p>
            @endforelse
            <p data-ms-no-results class="hidden px-3 py-4 text-center text-xs text-gray-500">No matching records found.</p>
        </div>
    </div>
</div>
