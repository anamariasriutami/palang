@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3 ">
        <p class="text-ink-soft">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-quiet opacity-40" aria-disabled="true"><x-icon name="chevron-left" :size="16" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-quiet" aria-label="Sebelumnya"><x-icon name="chevron-left" :size="16" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-ink-faint">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="min-w-[2.25rem] bg-ink px-2 py-1.5 text-center font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="link min-w-[2.25rem] px-2 py-1.5 text-center">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-quiet" aria-label="Berikutnya"><x-icon name="chevron-right" :size="16" /></a>
            @else
                <span class="btn-quiet opacity-40" aria-disabled="true"><x-icon name="chevron-right" :size="16" /></span>
            @endif
        </div>
    </nav>
@endif
