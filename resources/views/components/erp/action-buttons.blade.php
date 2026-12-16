@props([
    'viewUrl' => null,
    'editUrl' => null,
    'confirmUrl' => null,
    'confirmTitle' => 'Confirm / Approve',
    'deleteUrl' => null,
    'deleteConfirm' => 'Are you sure you want to delete this item?',
])

<div class="inline-flex items-center justify-end gap-1">
    {{ $slot }}

    @if ($confirmUrl)
        <form method="POST" action="{{ $confirmUrl }}" class="inline">
            @csrf
            <button type="submit" title="{{ $confirmTitle }}" aria-label="{{ $confirmTitle }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-success-600 transition hover:bg-success-50 dark:text-success-400 dark:hover:bg-success-500/15">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </button>
        </form>
    @endif

    @if ($viewUrl)
        <a href="{{ $viewUrl }}" title="View Details" aria-label="View Details"
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
        </a>
    @endif

    @if ($editUrl)
        <a href="{{ $editUrl }}" title="Edit" aria-label="Edit"
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-brand-600 transition hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/15">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 112.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487z" />
            </svg>
        </a>
    @endif

    @if ($deleteUrl)
        <form method="POST" action="{{ $deleteUrl }}" class="inline" data-confirm="{{ $deleteConfirm }}">
            @csrf @method('DELETE')
            <button type="submit" title="Delete" aria-label="Delete"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-error-500 transition hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/15">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-9 0h10" />
                </svg>
            </button>
        </form>
    @endif
</div>
