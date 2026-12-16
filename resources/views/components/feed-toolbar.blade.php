@props([
    'viewMode' => 'compact',
    'showMobileCreateCommunity' => false,
    'showFeedTabs' => false,
    'activeFeed' => 'latest',
    'perPage' => null,
    'perPageOptions' => \App\Support\FeedPerPagePreference::ALLOWED,
])

<div class="panel-elevated rounded-xl border border-hairline/20 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-1.5">
        @if ($showFeedTabs)
            <a href="{{ request()->fullUrlWithQuery(['feed' => null, 'page' => null]) }}"
               aria-current="{{ $activeFeed !== 'followed' ? 'page' : 'false' }}"
               class="px-3 py-1.5 rounded-lg text-xs transition-colors {{ $activeFeed !== 'followed' ? 'bg-accent text-accent-ink font-bold' : 'bg-surface-alt border border-hairline/20 text-ink-muted hover:text-ink-strong font-medium' }}">
                Latest
            </a>
            @auth
                <a href="{{ request()->fullUrlWithQuery(['feed' => 'followed', 'page' => null]) }}"
                   aria-current="{{ $activeFeed === 'followed' ? 'page' : 'false' }}"
                   class="px-3 py-1.5 rounded-lg text-xs transition-colors {{ $activeFeed === 'followed' ? 'bg-accent text-accent-ink font-bold' : 'bg-surface-alt border border-hairline/20 text-ink-muted hover:text-ink-strong font-medium' }}">
                    Followed
                </a>
            @endauth
        @else
            <span class="px-3 py-1.5 rounded-lg bg-accent text-accent-ink text-xs font-bold">
                Latest
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($perPage !== null)
            <div class="inline-flex items-center gap-1 p-0.5 rounded-lg bg-surface-alt border border-hairline/20"
                 role="group"
                 aria-label="Posts per page">
                <span class="pl-2 pr-1 text-[11px] font-medium text-ink-muted select-none">Show</span>
                @foreach ($perPageOptions as $option)
                    <a href="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => null]) }}"
                       aria-pressed="{{ (int) $perPage === (int) $option ? 'true' : 'false' }}"
                       class="px-2 py-1.5 rounded-md font-mono text-xs tabular-nums transition-colors {{ (int) $perPage === (int) $option ? 'bg-accent text-accent-ink font-bold' : 'text-ink-muted hover:text-ink-strong font-medium' }}">
                        {{ $option }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="inline-flex items-center p-0.5 rounded-lg bg-surface-alt border border-hairline/20"
             role="group"
             aria-label="Feed layout">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'compact', 'page' => null]) }}"
               aria-pressed="{{ $viewMode === 'compact' ? 'true' : 'false' }}"
               class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs transition-colors {{ $viewMode === 'compact' ? 'bg-accent text-accent-ink font-bold' : 'text-ink-muted hover:text-ink-strong font-medium' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
                <span>Compact</span>
            </a>

            <a href="{{ request()->fullUrlWithQuery(['view' => 'card', 'page' => null]) }}"
               aria-pressed="{{ $viewMode === 'card' ? 'true' : 'false' }}"
               class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs transition-colors {{ $viewMode === 'card' ? 'bg-accent text-accent-ink font-bold' : 'text-ink-muted hover:text-ink-strong font-medium' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="5" width="16" height="14" rx="2"/>
                    <path stroke-linecap="round" d="M4 11h16"/>
                </svg>
                <span>Card</span>
            </a>
        </div>

        @if ($showMobileCreateCommunity)
            @auth
                <a href="{{ route('communities.create') }}"
                   class="lg:hidden px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold">
                    + New Community
                </a>
            @endauth
        @endif
    </div>
</div>
