@props(['groupedPermissions', 'selectedIds' => []])

<div data-permission-matrix class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-900/50">
        <input
            type="text"
            data-permission-search
            placeholder="Search module or permission..."
            class="erp-input max-w-sm bg-white dark:bg-gray-900"
        />
        <div class="flex flex-wrap gap-2">
            <button type="button" data-select-all-permissions class="erp-btn-secondary text-xs">Select All Permissions</button>
            <button type="button" data-clear-all-permissions class="erp-btn-secondary text-xs">Clear All</button>
        </div>
    </div>

    <div class="space-y-3">
        @foreach ($groupedPermissions as $moduleGroup)
            <div data-module-card data-module-label="{{ $moduleGroup['label'] }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <button type="button" data-module-toggle class="flex items-center gap-2 text-left text-sm font-semibold text-gray-900 dark:text-white">
                        <span>{{ $moduleGroup['label'] }}</span>
                        <span data-module-count class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">0/0</span>
                    </button>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" data-module-select-all class="font-medium text-brand-600 hover:underline dark:text-brand-400">Select All</button>
                        <span class="text-gray-300 dark:text-gray-700">|</span>
                        <button type="button" data-module-clear class="text-gray-500 hover:underline dark:text-gray-400">Clear</button>
                    </div>
                </div>

                <div data-module-body class="mt-3 flex flex-wrap items-center gap-3">
                    @foreach ($moduleGroup['permissions'] as $perm)
                        <label
                            data-permission-row
                            data-permission-text="{{ $perm->name }} {{ $perm->slug }} {{ $perm->action }}"
                            title="{{ $perm->slug }}"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-gray-50/70 px-3 py-1.5 text-sm text-gray-700 transition hover:border-brand-300 hover:bg-brand-50/40 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-200 dark:hover:border-brand-600"
                        >
                            <input
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $perm->id }}"
                                data-permission-checkbox
                                @checked(in_array($perm->id, $selectedIds, true))
                                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                            />
                            <span class="font-medium">{{ \App\Services\Authorization\PermissionCatalogService::actionLabel($perm->action) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
