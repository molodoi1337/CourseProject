@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 border-t border-line px-4 py-3 text-sm" aria-label="Страницы">
        <div class="text-muted">
            Показаны {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}
        </div>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm btn-icon opacity-50"><x-icon name="chevron-left" /></span>
            @else
                <a class="btn btn-secondary btn-sm btn-icon" href="{{ $paginator->previousPageUrl() }}" rel="prev" title="Назад"><x-icon name="chevron-left" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-muted">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-primary btn-sm min-w-8 px-2" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="btn btn-secondary btn-sm min-w-8 px-2" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="btn btn-secondary btn-sm btn-icon" href="{{ $paginator->nextPageUrl() }}" rel="next" title="Вперёд"><x-icon name="chevron-right" /></a>
            @else
                <span class="btn btn-secondary btn-sm btn-icon opacity-50"><x-icon name="chevron-right" /></span>
            @endif
        </div>
    </nav>
@endif
