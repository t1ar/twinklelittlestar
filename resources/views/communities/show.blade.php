<x-app-layout active="communities">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Stitch Community Header Banner Card -->
        <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-xl bg-accent/15 border border-accent/35 flex items-center justify-center font-bold text-accent text-xl shrink-0">
                    {{ strtoupper(substr($community->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-bold text-xl sm:text-2xl text-ink-strong tracking-tight leading-tight">t/{{ $community->name }}</h1>
                        @if ($community->isPrivate())
                            <span class="badge-role-purple px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                                Private
                            </span>
                        @else
                            <span class="px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/35">
                                Public
                            </span>
                        @endif
                        @if ($community->require_post_approval)
                            <span class="px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide rounded-full bg-surface-alt text-accent border border-hairline/25">
                                Approve-first
                            </span>
                        @endif
                    </div>
                    @if ($community->description)
                        <p class="text-sm text-ink-muted mt-1">{{ $community->description }}</p>
                    @endif
                </div>
            </div>

            @auth
                <div class="flex flex-wrap items-center gap-2">
                    @if ($canManage)
                        <a href="{{ route('communities.manage', $community) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 bg-surface-alt border border-hairline/30 text-accent text-sm font-semibold rounded-lg nav-hover-gold transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4z"/>
                            </svg>
                            <span>Manage</span>
                        </a>
                    @endif

                    @if ($isCreator)
                        <span class="px-3 py-2 text-xs font-bold rounded-lg bg-accent/15 text-accent border border-accent/35">
                            Creator
                        </span>
                    @elseif ($isMember)
                        <form method="POST" action="{{ route('communities.leave', $community) }}">
                            @csrf @method('DELETE')
                            <button class="px-4 py-2 bg-surface-alt border border-hairline/25 text-accent text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Leave
                            </button>
                        </form>
                    @elseif (! $isBanned && $community->isPublic())
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button class="px-4 py-2 bg-surface-alt border border-hairline/25 text-accent text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Join
                            </button>
                        </form>
                    @endif

                    @if ($canCreatePost)
                        <a href="{{ route('posts.create', $community) }}"
                           class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow">
                            New post
                        </a>
                    @endif
                </div>
            @endauth
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_270px] xl:grid-cols-[1fr_300px] gap-6">
        <div class="space-y-4 min-w-0">
            @if (session('status'))
                <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @if ($isBanned)
                <div class="rounded-xl bg-danger/10 border border-danger/40 px-5 py-4 text-sm text-danger space-y-1">
                    <p class="font-semibold">You are banned from this community.</p>
                    @if ($activeBan->reason)
                        <p class="text-ink">Reason: {{ $activeBan->reason }}</p>
                    @endif
                    <p class="text-xs text-ink-muted">
                        @if ($activeBan->expires_at)
                            Ban expires {{ $activeBan->expires_at->diffForHumans() }} ({{ $activeBan->expires_at->toDayDateTimeString() }}).
                        @else
                            This ban is permanent.
                        @endif
                    </p>
                </div>
            @endif

            @if (! $canViewContent)
                <div class="panel-elevated p-8 rounded-xl border border-hairline/20 text-center space-y-4">
                    <h3 class="text-lg font-semibold text-ink-strong">This is a private community</h3>
                    <p class="text-sm text-ink">
                        Only approved members can view posts, submit posts, or comment here.
                    </p>

                    @auth
                        @if (! $isBanned)
                            @if ($joinRequest && $joinRequest->status === 'pending')
                                <span class="inline-block px-4 py-2 rounded-lg bg-accent/15 border border-accent/35 text-sm font-medium text-accent">
                                    Join request pending approval
                                </span>
                            @else
                                @if ($joinRequest && $joinRequest->status === 'rejected')
                                    <p class="text-xs text-danger">Your previous join request was declined.</p>
                                @endif
                                <form method="POST" action="{{ route('communities.join', $community) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-5 py-2.5 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                                        Request to join
                                    </button>
                                </form>
                            @endif
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-block px-5 py-2.5 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow">
                            Log in to request access
                        </a>
                    @endauth
                </div>
            @else
                @if ($myUnapprovedPosts->isNotEmpty())
                    <div class="panel-elevated p-4 rounded-xl border border-hairline/25 space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-accent">
                            Your pending &amp; rejected posts
                        </h3>
                        @foreach ($myUnapprovedPosts as $myPost)
                            <a href="{{ route('posts.show', $myPost) }}"
                               class="flex items-center justify-between gap-3 p-2.5 rounded-lg bg-surface-alt hover:border-accent/40 border border-hairline/15 transition-colors">
                                <span class="text-sm font-medium text-ink-strong truncate">{{ $myPost->title }}</span>
                                @if ($myPost->isPending())
                                    <span class="badge-role-amber px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/40">
                                        Pending
                                    </span>
                                @else
                                    <span class="badge-role-rose px-2 py-0.5 text-[10px] font-semibold rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40">
                                        Rejected
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif

                <x-feed-toolbar :view-mode="$viewMode" />

                @forelse ($posts as $post)
                    @php($badge = $badgesByUser[$post->user_id] ?? ['is_admin' => false, 'roles' => collect()])
                    <x-post-card
                        :post="$post"
                        :view-mode="$viewMode"
                        :user-vote="$postVotes[$post->id] ?? 0"
                        :can-vote="$canVote"
                        :show-community="false"
                        :author-badge="$badge" />
                @empty
                    <div class="panel-elevated p-10 rounded-xl border border-hairline/20 text-center text-sm text-ink-muted">
                        No posts yet.
                    </div>
                @endforelse

                <div>
                    {{ $posts->links() }}
                </div>
            @endif
        </div>

        <aside class="lg:sticky lg:top-20 self-start space-y-4">
            <x-community-info-card
                :community="$community"
                :online-count="$onlineCount"
                :is-member="$isMember"
                :is-creator="$isCreator"
                :is-banned="$isBanned"
                :join-request="$joinRequest"
                :show-join-button="false"
                :show-visit-link="false"
                :show-approval-row="true" />
        </aside>
        </div>
    </div>
</x-app-layout>
