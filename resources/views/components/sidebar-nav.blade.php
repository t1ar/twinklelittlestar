@props([
    'active' => '',
    'joinedCommunities' => collect(),
    'recentCommunities' => collect(),
    'popularCommunities' => collect(),
    'mobile' => false,
])

@php
    $routeCommunity = request()->route('community');
    $routePost = request()->route('post');
    $currentCommunityId = $routeCommunity instanceof \App\Models\Community
        ? $routeCommunity->id
        : ($routePost instanceof \App\Models\Post ? $routePost->community_id : null);
    $isHomeActive = $active === 'home' || request()->routeIs('home');
    $isExploreActive = request()->routeIs('communities.index');
@endphp

<div class="flex flex-col justify-between h-full py-4 px-3 space-y-5"
     x-data="{ recentOpen: true, joinedOpen: true, popularOpen: true }">
    <div class="space-y-4">
        @if ($mobile)
            <div class="flex items-center justify-between px-2 pb-3 border-b border-hairline/15">
                <a href="{{ route('home') }}" class="flex items-center gap-2 select-none">
                    <svg class="w-4 h-4 text-accent shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2L14.2 9.8L22 12L14.2 14.2L12 22L9.8 14.2L2 12L9.8 9.8Z"/>
                    </svg>
                    <span class="logo-twinkle text-xl text-ink-strong">Twinkle</span>
                </a>
                <button type="button" id="closeMobileSidebarBtn" aria-label="Close navigation menu"
                    class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-md text-ink-muted hover:text-accent text-xl leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        <!-- Primary Navigation -->
        <nav class="space-y-1" aria-label="Sidebar primary navigation">
            <a href="{{ route('home') }}"
               class="nav-hover-gold flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors {{ $isHomeActive ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                <svg class="w-4 h-4 shrink-0" fill="{{ $isHomeActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                </svg>
                <span>Home</span>
            </a>

            <a href="{{ route('communities.index') }}"
               class="nav-hover-gold flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors {{ $isExploreActive ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.8 9.2l-1.9 5.6-5.7 1.9 1.9-5.6 5.7-1.9z"/>
                </svg>
                <span>Explore</span>
            </a>
        </nav>

        <!-- Section 1: Recent Communities -->
        <div class="pt-3 border-t border-hairline/15 space-y-1.5">
            <div class="flex items-center justify-between px-2">
                <button type="button" @click="recentOpen = !recentOpen"
                        class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-ink-muted hover:text-ink-strong transition-colors cursor-pointer">
                    <span>Recent</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="recentOpen ? 'rotate-0' : '-rotate-90'"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

                @if ($recentCommunities->isNotEmpty())
                    <form method="POST" action="{{ route('recent.communities.clear') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="text-[11px] font-medium text-ink-muted hover:text-accent transition-colors cursor-pointer">
                            Clear
                        </button>
                    </form>
                @endif
            </div>

            <div x-show="recentOpen" x-transition.opacity.duration.150ms class="space-y-0.5">
                @forelse ($recentCommunities as $recentCommunity)
                    <a href="{{ route('communities.show', $recentCommunity) }}"
                       class="nav-hover-gold flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs transition-colors {{ $currentCommunityId === $recentCommunity->id ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                        <span class="w-6 h-6 rounded-md bg-accent/15 border border-accent/30 flex items-center justify-center text-accent font-bold text-[11px] shrink-0">
                            {{ strtoupper(substr($recentCommunity->name, 0, 1)) }}
                        </span>
                        <span class="truncate flex-1">t/{{ $recentCommunity->name }}</span>
                        @if ($recentCommunity->isPrivate())
                            <svg class="w-3 h-3 text-ink-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2"/>
                                <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/>
                            </svg>
                        @endif
                    </a>
                @empty
                    <p class="px-2.5 py-1.5 text-[11px] text-ink-muted">No recent communities yet.</p>
                @endforelse
            </div>
        </div>

        @auth
            <!-- Joined Communities Section -->
            <div class="pt-3 border-t border-hairline/15 space-y-1.5">
                <button type="button" @click="joinedOpen = !joinedOpen"
                        class="w-full flex items-center justify-between px-2 text-[11px] font-bold uppercase tracking-wider text-ink-muted hover:text-ink-strong transition-colors cursor-pointer">
                    <span>Your Communities</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="joinedOpen ? 'rotate-0' : '-rotate-90'"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

                <div x-show="joinedOpen" x-transition.opacity.duration.150ms class="space-y-0.5">
                    <a href="{{ route('communities.create') }}"
                       class="nav-hover-gold flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-semibold text-accent transition-colors">
                        <span class="w-6 h-6 rounded-md bg-surface-alt border border-hairline/25 flex items-center justify-center text-accent shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                        </span>
                        <span>Create a community</span>
                    </a>

                    @forelse ($joinedCommunities as $joinedCommunity)
                        <a href="{{ route('communities.show', $joinedCommunity) }}"
                           class="nav-hover-gold flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs transition-colors {{ $currentCommunityId === $joinedCommunity->id ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                            <span class="w-6 h-6 rounded-md bg-accent/15 border border-accent/30 flex items-center justify-center text-accent font-bold text-[11px] shrink-0">
                                {{ strtoupper(substr($joinedCommunity->name, 0, 1)) }}
                            </span>
                            <span class="truncate flex-1">t/{{ $joinedCommunity->name }}</span>
                            @if ($joinedCommunity->isPrivate())
                                <svg class="w-3 h-3 text-ink-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                                    <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/>
                                </svg>
                            @endif
                        </a>
                    @empty
                        <p class="px-2.5 py-1.5 text-[11px] text-ink-muted">You haven't joined any communities yet.</p>
                    @endforelse
                </div>
            </div>
        @endauth

        <!-- Section 3: Popular Communities -->
        <div class="pt-3 border-t border-hairline/15 space-y-1.5">
            <button type="button" @click="popularOpen = !popularOpen"
                    class="w-full flex items-center justify-between px-2 text-[11px] font-bold uppercase tracking-wider text-ink-muted hover:text-ink-strong transition-colors cursor-pointer">
                <span>Popular Communities</span>
                <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="popularOpen ? 'rotate-0' : '-rotate-90'"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                </svg>
            </button>

            <div x-show="popularOpen" x-transition.opacity.duration.150ms class="space-y-0.5">
                @forelse ($popularCommunities as $popularCommunity)
                    <a href="{{ route('communities.show', $popularCommunity) }}"
                       class="nav-hover-gold flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs transition-colors {{ $currentCommunityId === $popularCommunity->id ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                        <span class="w-6 h-6 rounded-md bg-accent/15 border border-accent/30 flex items-center justify-center text-accent font-bold text-[11px] shrink-0">
                            {{ strtoupper(substr($popularCommunity->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">t/{{ $popularCommunity->name }}</div>
                            <div class="font-mono text-[10px] text-ink-muted tabular-nums">
                                {{ $popularCommunity->members_count }} members
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="px-2.5 py-1.5 text-[11px] text-ink-muted">No communities yet.</p>
                @endforelse

                <a href="{{ route('communities.index') }}"
                   class="block px-2.5 pt-1.5 text-[11px] font-semibold text-accent hover:underline">
                    See all communities →
                </a>
            </div>
        </div>

        @if ($mobile)
            @auth
                <div class="pt-3 border-t border-hairline/15 space-y-1">
                    <a href="{{ route('notifications.index') }}"
                       class="nav-hover-gold flex items-center gap-3 px-3 py-2 rounded-lg text-xs {{ ($active === 'notifications' || request()->routeIs('notifications.*')) ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                        <span>Notifications</span>
                    </a>
                    <a href="{{ route('profile.edit') }}"
                       class="nav-hover-gold flex items-center gap-3 px-3 py-2 rounded-lg text-xs {{ ($active === 'profile' || request()->routeIs('profile.*')) ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                        <span>Profile</span>
                    </a>
                    <a href="{{ route('settings') }}"
                       class="nav-hover-gold flex items-center gap-3 px-3 py-2 rounded-lg text-xs {{ ($active === 'settings' || request()->routeIs('settings')) ? 'bg-accent/15 text-accent font-semibold' : 'text-ink' }}">
                        <span>Settings</span>
                    </a>
                </div>
            @endauth
        @endif
    </div>

    <p class="px-2 pt-3 border-t border-hairline/10 text-[11px] text-ink-muted">
        Twinkle Little Star
    </p>
</div>
