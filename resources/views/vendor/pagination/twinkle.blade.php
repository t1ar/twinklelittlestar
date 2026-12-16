@if ($paginator->hasPages())
    <nav role="navigation"
         aria-label="{{ __('Pagination Navigation') }}"
         class="panel-elevated rounded-xl border border-hairline/20 px-4 py-3 flex flex-col sm:flex-row items-center justify-between gap-3">
        {{-- Mobile --}}
        <div class="flex items-center justify-between w-full sm:hidden gap-2">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true"
                      class="px-3 py-1.5 rounded-lg bg-surface-alt/60 border border-hairline/15 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   rel="prev"
                   class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            <span class="font-mono text-xs text-ink-muted tabular-nums">
                Page <span class="font-semibold text-ink-strong">{{ $paginator->currentPage() }}</span> / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   rel="next"
                   class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span aria-disabled="true"
                      class="px-3 py-1.5 rounded-lg bg-surface-alt/60 border border-hairline/15 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        {{-- Desktop --}}
        <div class="hidden sm:flex items-center justify-between w-full gap-4">
            <p class="text-xs text-ink-muted font-mono tabular-nums">
                Showing
                <span class="font-semibold text-ink-strong">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink-strong">{{ $paginator->lastItem() }}</span>
                of
                <span class="font-semibold text-ink-strong">{{ $paginator->total() }}</span>
            </p>

            <div class="inline-flex items-center gap-1">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true"
                          aria-label="{{ __('pagination.previous') }}"
                          class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-surface-alt/60 border-hairline/15 text-ink-muted/50 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}"
                       rel="prev"
                       aria-label="{{ __('pagination.previous') }}"
                       class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-surface-alt border-hairline/25 text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true"
                              class="px-2 py-1 text-xs font-mono text-ink-muted select-none">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                      class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-lg bg-accent text-accent-ink font-mono text-xs font-bold tabular-nums shadow-sm">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}"
                                   aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                                   class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-lg bg-surface-alt border border-hairline/25 text-ink font-mono text-xs font-medium tabular-nums hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}"
                       rel="next"
                       aria-label="{{ __('pagination.next') }}"
                       class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-surface-alt border-hairline/25 text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true"
                          aria-label="{{ __('pagination.next') }}"
                          class="w-8 h-8 inline-flex items-center justify-center rounded-lg border bg-surface-alt/60 border-hairline/15 text-ink-muted/50 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
