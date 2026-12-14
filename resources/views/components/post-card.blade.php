@props([
    'post',
    'viewMode' => 'compact',
    'userVote' => 0,
    'canVote' => false,
    'showCommunity' => true,
    'authorBadge' => null,
    'pollData' => null,
])

<article class="panel-elevated rounded-xl p-5 border border-hairline/20 hover:border-accent/45 transition-colors">
    @if ($viewMode === 'card')
        <div class="space-y-3">
            <div class="text-xs text-ink-muted flex flex-wrap items-center gap-1.5">
                @if ($showCommunity)
                    <a href="{{ route('communities.show', $post->community) }}"
                       data-hover-community="{{ $post->community->slug }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-alt border border-hairline/20 text-accent font-medium nav-hover-gold">
                        @if ($post->community->avatar_url)
                            <img src="{{ $post->community->avatar_url }}" alt="" class="w-3.5 h-3.5 rounded-full object-cover shrink-0">
                        @endif
                        <span>t/{{ $post->community->name }}</span>
                    </a>
                    <span>·</span>
                @endif
                <a href="{{ route('users.show', $post->user) }}"
                   data-hover-user="{{ $post->user->username }}"
                   class="inline-flex items-center gap-1.5 text-ink hover:text-accent transition-colors">
                    @if ($post->user->avatar_url)
                        <img src="{{ $post->user->avatar_url }}" alt="" class="w-4 h-4 rounded-full object-cover shrink-0">
                    @endif
                    <span>by {{ $post->user->name }}</span>
                </a>
                <x-role-badge
                    :is-developer="$post->user?->isDeveloper() ?? false"
                    :is-admin="$authorBadge['is_admin'] ?? false"
                    :roles="$authorBadge['roles'] ?? []" />
                <span>·</span>
                <span class="font-mono tabular-nums">{{ $post->created_at->diffForHumans() }}</span>
                @if ($post->isEdited())
                    <span>·</span>
                    <span class="font-mono tabular-nums text-ink-muted"
                          data-local-title="{{ $post->edited_at->toIso8601String() }}"
                          data-local-title-prefix="Edited "
                          title="Edited {{ $post->edited_at->format('M j, Y H:i') }} UTC">Edited</span>
                @endif
            </div>

            <div>
                @if ($post->flair)
                    <div class="mb-1.5">
                        <x-flair-badge :flair="$post->flair" :community="$post->community" />
                    </div>
                @endif
                <a href="{{ route('posts.show', $post) }}" class="block group">
                    <h3 class="font-semibold text-ink-strong text-lg sm:text-xl tracking-tight group-hover:text-accent transition-colors">
                        {{ $post->title }}
                    </h3>
                </a>

                @if ($post->url)
                    <a href="{{ $post->url }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 mt-2 px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/20 text-xs text-accent hover:underline break-all">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 14L21 3m0 0h-6m6 0v6M14 10l-4 4m-3 7H5a2 2 0 01-2-2V7a2 2 0 012-2h6"/>
                        </svg>
                        <span>{{ $post->url }}</span>
                    </a>
                @endif
            </div>

            @if ($post->images->isNotEmpty())
                <x-post-media :images="$post->images" :title="$post->title" />
            @endif

            @if ($post->poll && $pollData)
                <x-poll-card :poll-data="$pollData" :can-vote="$canVote" :compact="true" />
            @endif

            @if ($post->tierList)
                <x-tier-list-board :tier-list="$post->tierList" :post="$post" :preview="true" :show-actions="false" />
            @endif

            @if ($post->body)
                <a href="{{ route('posts.show', $post) }}" class="block">
                    <p class="text-sm text-ink leading-relaxed max-w-[65ch]">
                        {{ \Illuminate\Support\Str::limit($post->body, $post->images->isNotEmpty() ? 140 : 350) }}
                    </p>
                </a>
            @endif

            <div class="pt-3 border-t border-hairline/15 flex items-center justify-between gap-3 text-xs text-ink-muted">
                <div class="flex items-center gap-3">
                    <x-vote-control
                        :action="route('posts.vote', $post)"
                        :score="$post->score ?? 0"
                        :user-vote="$userVote"
                        :can-vote="$canVote" />
                    <a href="{{ route('posts.show', $post) }}" class="font-mono tabular-nums hover:text-accent transition-colors">
                        {{ $post->comments_count ?? 0 }} comments
                    </a>
                </div>
                <a href="{{ route('posts.show', $post) }}" class="font-medium text-ink-muted hover:text-accent transition-colors">
                    Open discussion →
                </a>
            </div>
        </div>
    @else
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="text-xs text-ink-muted mb-2 flex flex-wrap items-center gap-1.5">
                    @if ($showCommunity)
                        <a href="{{ route('communities.show', $post->community) }}"
                           data-hover-community="{{ $post->community->slug }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-alt border border-hairline/20 text-accent font-medium nav-hover-gold">
                            @if ($post->community->avatar_url)
                                <img src="{{ $post->community->avatar_url }}" alt="" class="w-3.5 h-3.5 rounded-full object-cover shrink-0">
                            @endif
                            <span>t/{{ $post->community->name }}</span>
                        </a>
                        <span>·</span>
                    @endif
                    <a href="{{ route('users.show', $post->user) }}"
                       data-hover-user="{{ $post->user->username }}"
                       class="inline-flex items-center gap-1.5 text-ink hover:text-accent transition-colors">
                        @if ($post->user->avatar_url)
                            <img src="{{ $post->user->avatar_url }}" alt="" class="w-4 h-4 rounded-full object-cover shrink-0">
                        @endif
                        <span>by {{ $post->user->name }}</span>
                    </a>
                    <x-role-badge
                        :is-developer="$post->user?->isDeveloper() ?? false"
                        :is-admin="$authorBadge['is_admin'] ?? false"
                        :roles="$authorBadge['roles'] ?? []" />
                    <span>·</span>
                    <span class="font-mono tabular-nums">{{ $post->created_at->diffForHumans() }}</span>
                    @if ($post->isEdited())
                        <span>·</span>
                        <span class="font-mono tabular-nums text-ink-muted"
                              data-local-title="{{ $post->edited_at->toIso8601String() }}"
                              data-local-title-prefix="Edited "
                              title="Edited {{ $post->edited_at->format('M j, Y H:i') }} UTC">Edited</span>
                    @endif
                </div>

                @if ($post->flair)
                    <div class="mb-1">
                        <x-flair-badge :flair="$post->flair" :community="$post->community" />
                    </div>
                @endif
                <a href="{{ route('posts.show', $post) }}" class="block group">
                    <h3 class="font-semibold text-ink-strong text-lg tracking-tight group-hover:text-accent transition-colors">
                        {{ $post->title }}
                    </h3>
                    @if ($post->body)
                        <p class="mt-1.5 text-sm text-ink leading-relaxed max-w-[65ch]">
                            {{ \Illuminate\Support\Str::limit($post->body, 180) }}
                        </p>
                    @endif
                </a>

                @if ($post->poll || $post->tierList)
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                        @if ($post->poll && $pollData)
                            <a href="{{ route('posts.show', $post) }}"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-accent/15 text-accent border border-accent/30 font-semibold">
                                <span>Poll · {{ $pollData['total_voters'] }} {{ $pollData['total_voters'] === 1 ? 'vote' : 'votes' }} · {{ $pollData['is_closed'] ? 'Closed' : 'Open' }}</span>
                            </a>
                        @endif
                        @if ($post->tierList)
                            <a href="{{ route('posts.show', $post) }}"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-alt text-ink-strong border border-hairline/30 font-semibold">
                                <span>Tier List · {{ $post->tierList->items->count() }} items</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($post->images->isNotEmpty())
                @php($firstImage = $post->images->first())
                <button type="button"
                        data-lightbox-endpoint="{{ route('posts.images', $post) }}"
                        data-lightbox-preview="{{ $firstImage->thumb_url }}"
                        data-lightbox-alt="{{ $post->title }}"
                        aria-label="Preview image for {{ $post->title }}"
                        class="relative shrink-0 w-24 h-20 sm:w-28 sm:h-24 overflow-hidden rounded-lg bg-surface-alt border border-hairline/20 cursor-zoom-in">
                    <img src="{{ $firstImage->thumb_url }}"
                         alt="{{ $post->title }}"
                         loading="lazy"
                         class="w-full h-full object-cover" />
                    @if ($post->images->count() > 1)
                        <span class="absolute bottom-1 right-1 px-1.5 py-0.5 font-mono text-[11px] font-bold rounded bg-canvas/90 text-accent border border-hairline/30">
                            +{{ $post->images->count() - 1 }}
                        </span>
                    @endif
                </button>
            @endif
        </div>

        <div class="mt-3.5 pt-3 border-t border-hairline/15 flex items-center justify-between gap-3 text-xs text-ink-muted">
            <div class="flex items-center gap-3">
                <x-vote-control
                    :action="route('posts.vote', $post)"
                    :score="$post->score ?? 0"
                    :user-vote="$userVote"
                    :can-vote="$canVote" />
                <a href="{{ route('posts.show', $post) }}" class="font-mono tabular-nums hover:text-accent transition-colors">
                    {{ $post->comments_count ?? 0 }} comments
                </a>
            </div>
            <a href="{{ route('posts.show', $post) }}" class="font-medium text-ink-muted hover:text-accent transition-colors">
                Open discussion →
            </a>
        </div>
    @endif
</article>
