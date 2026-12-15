@props(['action', 'searchPlaceholder' => 'Search...'])

<form method="GET" action="{{ $action }}" class="erp-card flex flex-wrap items-center gap-3 p-4">
    <input
        type="text"
        name="search"
        value="{{ request('search') }}"
        placeholder="{{ $searchPlaceholder }}"
        class="erp-input max-w-xs"
    />
    {{ $slot }}
    <button type="submit" class="erp-btn-primary">Filter</button>
    @if (request()->hasAny(['search', 'status']))
        <a href="{{ $action }}" class="erp-btn-secondary">Reset</a>
    @endif
</form>
