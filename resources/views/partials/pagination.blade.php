@if ($paginator->hasPages())
    <nav class="controls" aria-label="Flere sider">
        @if (! $paginator->onFirstPage())<a class="btn outline" href="{{ $paginator->previousPageUrl() }}">Nyere</a>@endif
        @if ($paginator->hasMorePages())<a class="btn outline" href="{{ $paginator->nextPageUrl() }}">Eldre</a>@endif
    </nav>
@endif
