<x-app-layout active="home">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_270px] xl:grid-cols-[1fr_300px] gap-6">
        <div class="space-y-4 min-w-0">
            <!-- Stitch Feed Toolbar -->
            <x-feed-toolbar :view-mode="$viewMode" :show-feed-tabs="true" :active-feed="$activeFeed" :per-page="$perPage" />

            @forelse ($posts as $post)
                <x-post-card
                    :post="$post"
                    :view-mode="$viewMode"
                    :user-vote="$postVotes[$post->id] ?? 0"
                    :can-vote="auth()->check() && ! isset($bannedCommunityIds[$post->community_id])"
                    :show-community="true"
                    :poll-data="$pollPayloads[$post->id] ?? null" />
            @empty
                <div class="panel-elevated rounded-xl p-10 border border-hairline/20 text-center space-y-3">
                    <svg class="w-8 h-8 text-accent mx-auto opacity-80" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z"/>
                    </svg>
                    @if ($activeFeed === 'followed')
                        <p class="text-sm text-ink">
                            {{ $hasFollowedCommunities ? 'No posts from your followed communities yet.' : "You haven't followed any communities yet." }}
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            <a href="{{ route('communities.index') }}"
                               class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow">
                                Explore Communities
                            </a>
                            <a href="{{ route('home') }}"
                               class="px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-ink text-xs font-semibold nav-hover-gold">
                                View Latest
                            </a>
                        </div>
                    @else
                        <p class="text-sm text-ink">No posts yet. Join or create a community to start posting!</p>
                    @endif
                </div>
            @endforelse

            <div>
                {{ $posts->links() }}
            </div>
        </div>

        <aside class="lg:sticky lg:top-20 self-start space-y-4">
            <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-semibold text-ink-strong">Recent Posts</h3>
                    @if ($recentPosts->isNotEmpty())
                        <form method="POST" action="{{ route('recent.posts.clear') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-accent hover:underline cursor-pointer">
                                Clear
                            </button>
                        </form>
                    @endif
                </div>

                @forelse ($recentPosts as $recentPost)
                    <a href="{{ route('posts.show', $recentPost) }}"
                       class="flex items-start justify-between gap-3 p-2.5 -mx-2.5 rounded-lg nav-hover-gold transition-colors group">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="text-[11px] text-ink-muted flex items-center gap-1.5 truncate">
                                <span class="text-accent font-medium truncate">t/{{ $recentPost->community->name }}</span>
                                <span>·</span>
                                <span class="font-mono tabular-nums shrink-0">{{ $recentPost->created_at->diffForHumans(short: true) }}</span>
                            </div>
                            <div class="font-medium text-xs text-ink-strong leading-snug line-clamp-2 group-hover:text-accent transition-colors">
                                {{ $recentPost->title }}
                            </div>
                            <div class="font-mono text-[10px] text-ink-muted tabular-nums">
                                {{ $recentPost->score ?? 0 }} pts · {{ $recentPost->comments_count }} comments
                            </div>
                        </div>

                        @if ($recentPost->images->isNotEmpty())
                            @php($recentThumb = $recentPost->images->first())
                            <div class="shrink-0 w-14 h-12 overflow-hidden rounded-md bg-surface-alt border border-hairline/20">
                                <img src="{{ $recentThumb->thumb_url }}"
                                     alt="{{ $recentPost->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover" />
                            </div>
                        @endif
                    </a>
                @empty
                    <div class="py-6 text-center space-y-2">
                        <svg class="w-6 h-6 text-accent/70 mx-auto" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z"/>
                        </svg>
                        <p class="text-xs text-ink-muted">Posts you view will appear here.</p>
                    </div>
                @endforelse
            </div>
        </aside>
    </div>
</x-app-layout>
