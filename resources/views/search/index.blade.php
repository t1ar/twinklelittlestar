<x-app-layout>
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Search Header -->
        <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
            <form method="GET" action="{{ route('search.index') }}" class="flex flex-wrap items-center gap-2.5">
                @if ($activeTab !== 'all')
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                @endif
                <div class="relative flex-1 min-w-[220px]">
                    <input type="search"
                           name="q"
                           value="{{ $rawQuery }}"
                           placeholder="Search communities, users, posts..."
                           autofocus
                           class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-xl pl-4 pr-10 py-2.5 text-sm" />
                    <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-accent">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                        </svg>
                    </span>
                </div>
                <button type="submit"
                        class="px-5 py-2.5 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-xl btn-glow cursor-pointer">
                    Search
                </button>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                <span>Tip: prefix with <code class="font-mono px-1.5 py-0.5 rounded bg-surface-alt border border-hairline/20 text-accent">t/</code> for communities or <code class="font-mono px-1.5 py-0.5 rounded bg-surface-alt border border-hairline/20 text-accent">@</code> for users.</span>
                @if ($term !== '')
                    <span class="font-mono tabular-nums">
                        {{ $counts['communities'] + $counts['users'] + $counts['posts'] }} results for "{{ $term }}"
                    </span>
                @endif
            </div>

            @if ($term !== '')
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-hairline/15">
                    @php
                        $tabs = [
                            'all' => 'All',
                            'communities' => 'Communities (' . $counts['communities'] . ')',
                            'users' => 'Users (' . $counts['users'] . ')',
                            'posts' => 'Posts (' . $counts['posts'] . ')',
                        ];
                    @endphp
                    @foreach ($tabs as $tabKey => $tabLabel)
                        <a href="{{ route('search.index', ['q' => $rawQuery, 'tab' => $tabKey]) }}"
                           class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === $tabKey ? 'bg-accent text-accent-ink' : 'bg-surface-alt border border-hairline/20 text-ink nav-hover-gold' }}">
                            {{ $tabLabel }}
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($term === '')
            <!-- Empty Query State -->
            <section class="panel-elevated rounded-xl border border-hairline/20 p-10 text-center space-y-3">
                <svg class="w-8 h-8 text-accent mx-auto opacity-85" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="6.5"/>
                    <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                </svg>
                <h1 class="text-base font-semibold text-ink-strong">Search Twinkle Little Star</h1>
                <p class="text-sm text-ink-muted max-w-md mx-auto">
                    Find communities, users, and posts—even with partial words or small typos.
                </p>
                <div class="pt-2">
                    <a href="{{ route('communities.index') }}"
                       class="inline-flex items-center px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold">
                        Explore Communities
                    </a>
                </div>
            </section>
        @else
            @php
                $totalResults = $counts['communities'] + $counts['users'] + $counts['posts'];
            @endphp

            @if ($activeTab === 'all' && $totalResults === 0)
                <section class="panel-elevated rounded-xl border border-hairline/20 p-10 text-center space-y-2">
                    <p class="text-base font-semibold text-ink-strong">No results found for "{{ $rawQuery }}"</p>
                    <p class="text-xs text-ink-muted">Try a shorter keyword or check your spelling.</p>
                </section>
            @endif

            <!-- Communities Section -->
            @if (($activeTab === 'all' && $communities->isNotEmpty()) || $activeTab === 'communities')
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-muted">
                            Communities ({{ $counts['communities'] }})
                        </h2>
                        @if ($activeTab === 'all' && $counts['communities'] > $communities->count())
                            <a href="{{ route('search.index', ['q' => $rawQuery, 'tab' => 'communities']) }}"
                               class="text-xs font-semibold text-accent hover:underline">
                                See all {{ $counts['communities'] }} communities →
                            </a>
                        @endif
                    </div>

                    @if ($communities->isEmpty())
                        <div class="panel-elevated rounded-xl border border-hairline/20 p-6 text-sm text-ink-muted text-center">
                            No communities matched "{{ $term }}".
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($communities as $community)
                                <div class="panel-elevated rounded-xl border border-hairline/20 p-4 flex items-start justify-between gap-3 hover:border-accent/45 transition-colors">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <x-avatar :src="$community->avatar_url" :name="$community->name" size="md" shape="rounded" />
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('communities.show', $community) }}"
                                                   data-hover-community="{{ $community->slug }}"
                                                   class="font-semibold text-sm text-ink-strong hover:text-accent transition-colors truncate">
                                                    t/{{ $community->name }}
                                                </a>
                                                @if ($community->isPrivate())
                                                    <span class="badge-role-purple px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                                                        Private
                                                    </span>
                                                @else
                                                    <span class="badge-role-emerald px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/40">
                                                        Public
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($community->description)
                                                <p class="text-xs text-ink line-clamp-2">{{ $community->description }}</p>
                                            @endif
                                            <div class="font-mono text-[11px] text-ink-muted tabular-nums">
                                                {{ $community->members_count }} members · {{ $community->posts_count }} posts
                                            </div>
                                        </div>
                                    </div>

                                    <a href="{{ route('communities.show', $community) }}"
                                       class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold">
                                        Open
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        @if ($activeTab === 'communities' && method_exists($communities, 'links'))
                            <div>{{ $communities->links() }}</div>
                        @endif
                    @endif
                </section>
            @endif

            <!-- Users Section -->
            @if (($activeTab === 'all' && $users->isNotEmpty()) || $activeTab === 'users')
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-muted">
                            Users ({{ $counts['users'] }})
                        </h2>
                        @if ($activeTab === 'all' && $counts['users'] > $users->count())
                            <a href="{{ route('search.index', ['q' => $rawQuery, 'tab' => 'users']) }}"
                               class="text-xs font-semibold text-accent hover:underline">
                                See all {{ $counts['users'] }} users →
                            </a>
                        @endif
                    </div>

                    @if ($users->isEmpty())
                        <div class="panel-elevated rounded-xl border border-hairline/20 p-6 text-sm text-ink-muted text-center">
                            No users matched "{{ $term }}".
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($users as $foundUser)
                                <div class="panel-elevated rounded-xl border border-hairline/20 p-4 flex items-start justify-between gap-3 hover:border-accent/45 transition-colors">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <x-avatar :src="$foundUser->avatar_url" :name="$foundUser->name" size="md" shape="circle" />
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('users.show', $foundUser) }}"
                                                   data-hover-user="{{ $foundUser->username }}"
                                                   class="font-semibold text-sm text-ink-strong hover:text-accent transition-colors truncate">
                                                    {{ $foundUser->name }}
                                                </a>
                                                <x-role-badge :is-developer="$foundUser->isDeveloper()" />
                                                @if ($foundUser->isSiteBanned())
                                                    <span class="badge-role-rose px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40">
                                                        Site Banned
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="font-mono text-xs text-ink-muted truncate">
                                                {{ 'u/' . $foundUser->username }}
                                            </div>
                                            @if ($foundUser->bio)
                                                <p class="text-xs text-ink line-clamp-2">{{ $foundUser->bio }}</p>
                                            @endif
                                            <div class="font-mono text-[11px] text-ink-muted tabular-nums">
                                                {{ $foundUser->posts_count }} posts · {{ $foundUser->comments_count }} comments
                                            </div>
                                        </div>
                                    </div>

                                    <a href="{{ route('users.show', $foundUser) }}"
                                       class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold">
                                        Profile
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        @if ($activeTab === 'users' && method_exists($users, 'links'))
                            <div>{{ $users->links() }}</div>
                        @endif
                    @endif
                </section>
            @endif

            <!-- Posts Section -->
            @if (($activeTab === 'all' && $posts->isNotEmpty()) || $activeTab === 'posts')
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-muted">
                            Posts ({{ $counts['posts'] }})
                        </h2>
                        @if ($activeTab === 'all' && $counts['posts'] > $posts->count())
                            <a href="{{ route('search.index', ['q' => $rawQuery, 'tab' => 'posts']) }}"
                               class="text-xs font-semibold text-accent hover:underline">
                                See all {{ $counts['posts'] }} posts →
                            </a>
                        @endif
                    </div>

                    @if ($posts->isEmpty())
                        <div class="panel-elevated rounded-xl border border-hairline/20 p-6 text-sm text-ink-muted text-center">
                            No posts matched "{{ $term }}".
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($posts as $post)
                                <x-post-card
                                    :post="$post"
                                    :view-mode="$viewMode"
                                    :user-vote="$postVotes[$post->id] ?? 0"
                                    :can-vote="auth()->check() && ! isset($bannedCommunityIds[$post->community_id])"
                                    :show-community="true"
                                    :poll-data="$pollPayloads[$post->id] ?? null" />
                            @endforeach
                        </div>

                        @if ($activeTab === 'posts' && method_exists($posts, 'links'))
                            <div>{{ $posts->links() }}</div>
                        @endif
                    @endif
                </section>
            @endif
        @endif
    </div>
</x-app-layout>
