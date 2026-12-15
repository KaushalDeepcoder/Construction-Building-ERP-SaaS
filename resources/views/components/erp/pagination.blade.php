@props(['paginator'])

@if ($paginator->hasPages())
    <div class="pt-2">
        {{ $paginator->links() }}
    </div>
@endif
