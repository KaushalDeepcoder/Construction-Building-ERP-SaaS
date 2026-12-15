<div class="erp-table-wrap">
    <table class="erp-table">
        @if (isset($head))
            <thead>
                {{ $head }}
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
