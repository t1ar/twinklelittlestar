@if ($paginator->hasPages())
    <nav role="navigation"
         aria-label="{{ __('Pagination Navigation') }}"
         class="panel-elevated rounded-xl border border-hairline/20 px-4 py-3 flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true"
                  class="px-3.5 py-1.5 rounded-lg bg-surface-alt/60 border border-hairline/15 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               rel="prev"
               class="px-3.5 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               rel="next"
               class="px-3.5 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink hover:text-accent hover:border-accent/45 nav-hover-gold transition-colors">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span aria-disabled="true"
                  class="px-3.5 py-1.5 rounded-lg bg-surface-alt/60 border border-hairline/15 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                {!! __('pagination.next') !!}
            </span>
        @endif
    </nav>
@endif
