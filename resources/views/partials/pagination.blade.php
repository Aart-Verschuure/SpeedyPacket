{{-- Paginanummers onder een lijst. Laravel levert de links via $paginator. --}}
@if ($paginator->hasPages())
    <nav class="flex flex-wrap gap-1" aria-label="Paginering">
        @if ($paginator->onFirstPage())
            <span class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground">&laquo; Vorige</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted">&laquo; Vorige</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="rounded-md border border-[#3753a2] bg-[#3753a2] px-3 py-1.5 text-sm text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="rounded-md border px-3 py-1.5 text-sm hover:bg-muted">Volgende &raquo;</a>
        @else
            <span class="rounded-md border px-3 py-1.5 text-sm text-muted-foreground">Volgende &raquo;</span>
        @endif
    </nav>
@endif
