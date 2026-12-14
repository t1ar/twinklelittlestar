@props([
    'community',
    'onlineCount' => 0,
    'isMember' => false,
    'isCreator' => false,
    'isBanned' => false,
    'joinRequest' => null,
    'showJoinButton' => true,
    'showVisitLink' => false,
    'showApprovalRow' => false,
])

<div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-4">
    <!-- Header: Community Name & Public/Private Identifier -->
    <div class="flex items-start justify-between gap-2.5">
        <a href="{{ route('communities.show', $community) }}"
           data-hover-community="{{ $community->slug }}"
           class="flex items-center gap-2.5 min-w-0 group">
            <x-avatar :src="$community->avatar_url" :name="$community->name" size="md" shape="rounded" />
            <h3 class="font-semibold text-ink-strong truncate group-hover:text-accent transition-colors">
                t/{{ $community->name }}
            </h3>
        </a>

        @if ($community->isPrivate())
            <span class="badge-role-purple inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40 shrink-0">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                    <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/>
                </svg>
                <span>Private</span>
            </span>
        @else
            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-accent/15 text-accent border border-accent/35 shrink-0">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/>
                </svg>
                <span>Public</span>
            </span>
        @endif
    </div>

    <!-- Description -->
    <p class="text-xs text-ink leading-relaxed">
        {{ $community->description ?: 'A space for members of t/' . $community->name . ' to share posts and discussions.' }}
    </p>

    <!-- Stats Strip: Members & Online -->
    <div class="border-y border-hairline/15 py-3 grid grid-cols-2 gap-3">
        <div>
            <div class="font-mono text-base font-bold text-ink-strong tabular-nums">
                {{ number_format($community->members_count ?? 0) }}
            </div>
            <div class="text-[11px] text-ink-muted">Members</div>
        </div>

        <div>
            <div class="flex items-center gap-1.5 font-mono text-base font-bold text-ink-strong tabular-nums">
                <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block shrink-0" aria-hidden="true"></span>
                <span>{{ number_format($onlineCount) }}</span>
            </div>
            <div class="text-[11px] text-ink-muted">Online</div>
        </div>
    </div>

    @if ($showApprovalRow)
        <div class="flex items-center justify-between text-xs text-ink-muted">
            <span>Post Approval</span>
            <span class="font-medium text-ink-strong">{{ $community->require_post_approval ? 'Required' : 'Open' }}</span>
        </div>
    @endif

    @if ($community->chat_enabled && auth()->check())
        <div>
            @if ($community->canAccessChat(auth()->user()))
                <button type="button"
                        x-data
                        @click="$store.messenger.openCommunity(@js($community->slug))"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                    </svg>
                    <span>Community Chat</span>
                </button>
            @elseif (! $isBanned && ! $isMember)
                <div class="w-full text-center px-3 py-2 rounded-lg bg-surface-alt/60 border border-hairline/15 text-[11px] text-ink-muted">
                    Join community to chat
                </div>
            @endif
        </div>
    @endif

    @if ($showJoinButton || $showVisitLink)
        <div class="space-y-2">
            @if ($showJoinButton)
                @auth
                    @if ($isCreator)
                        <div class="w-full text-center px-4 py-2 rounded-lg bg-accent/15 text-accent border border-accent/35 text-xs font-bold">
                            Creator
                        </div>
                    @elseif ($isBanned)
                        <div class="w-full text-center px-4 py-2 rounded-lg bg-danger/10 text-danger border border-danger/35 text-xs font-semibold">
                            Banned
                        </div>
                    @elseif ($isMember)
                        <form method="POST" action="{{ route('communities.leave', $community) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors cursor-pointer">
                                Joined · Leave
                            </button>
                        </form>
                    @elseif ($community->isPublic())
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                                Join
                            </button>
                        </form>
                    @elseif ($joinRequest && $joinRequest->status === 'pending')
                        <div class="w-full text-center px-4 py-2 rounded-lg bg-accent/15 border border-accent/35 text-xs font-medium text-accent">
                            Join request pending
                        </div>
                    @else
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                                Request to join
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}"
                       class="block w-full text-center px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow">
                        Join
                    </a>
                @endauth
            @endif

            @if ($showVisitLink)
                <a href="{{ route('communities.show', $community) }}"
                   class="block w-full text-center px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors">
                    Visit community
                </a>
            @endif
        </div>
    @endif
</div>
