@props([
    'active' => '',
    'showStarfield' => true,
])

@php
    $user = auth()->user();
    $rawUsername = $user->username ?? ($user->name ?? 'User');
    $cleanUsername = ltrim((string) $rawUsername, '@');
    $displayName = $user->name ?? 'User';
    $initials = strtoupper(substr(trim($displayName), 0, 1) ?: 'T');
    $avatarUrl = $user?->avatar_url;
    $routeCommunity = request()->route('community');
    $routePost = request()->route('post');
    $contextCommunity = $routeCommunity instanceof \App\Models\Community
        ? $routeCommunity
        : ($routePost instanceof \App\Models\Post ? $routePost->community : null);
    $createPostUrl = $contextCommunity
        ? route('posts.create.global', ['community' => $contextCommunity->slug])
        : route('posts.create.global');
@endphp

<div class="min-h-[100dvh] w-full bg-canvas text-ink relative flex flex-col">
    @if ($showStarfield)
        <div id="starField" class="night-stars fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>
    @endif

    <!-- STITCH STICKY TOP NAVIGATION BAR -->
    <header id="homeHeader" class="fixed top-0 left-0 right-0 z-40 w-full h-16 bg-surface/95 backdrop-blur-md border-b border-hairline/20">
        <div class="w-full h-full px-4 sm:px-6 flex items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button" id="mobileSidebarToggle" aria-label="Open navigation menu"
                    class="lg:hidden min-h-[44px] min-w-[44px] flex items-center justify-center rounded-lg text-accent nav-hover-gold cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <button type="button" id="desktopSidebarToggle" aria-label="Toggle sidebar" aria-expanded="true"
                    class="hidden lg:flex items-center justify-center w-9 h-9 rounded-lg bg-surface-alt border border-hairline/20 text-accent nav-hover-gold transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Brand Logo -->
                <a href="{{ route('home') }}" class="flex items-center gap-2 select-none">
                    <svg class="w-5 h-5 text-accent shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2L14.2 9.8L22 12L14.2 14.2L12 22L9.8 14.2L2 12L9.8 9.8Z"/>
                    </svg>
                    <span class="logo-twinkle text-2xl sm:text-[26px] text-ink-strong text-glow translate-y-[0.2em]">
                        Twinkle
                    </span>
                </a>
            </div>

            <!-- Centered Pill Search -->
            <div class="hidden md:block flex-1 max-w-md mx-auto relative"
                 data-global-search-root
                 data-suggest-url="{{ route('search.suggest') }}"
                 data-search-url="{{ route('search.index') }}">
                <form action="{{ route('search.index') }}" method="GET" role="search" class="home-search-wrap relative w-full rounded-full bg-surface-alt border border-hairline/20 focus-within:border-accent transition-colors flex items-center">
                    <input type="search"
                           name="q"
                           id="searchFeedInputDesktop"
                           data-global-search-input
                           value="{{ request()->routeIs('search.index') ? request('q') : '' }}"
                           placeholder="Search communities, users, posts..."
                           autocomplete="off"
                           aria-label="Search communities, users, and posts"
                           class="home-search-input w-full bg-transparent border-0 text-ink-strong placeholder-ink-muted text-sm pl-4 pr-20 py-1.5 rounded-full focus:outline-none focus:ring-0">
                    <div class="absolute inset-y-0 right-2.5 flex items-center gap-1.5">
                        <button type="button"
                                data-global-search-clear
                                aria-label="Clear search"
                                class="hidden w-5 h-5 rounded-full text-ink-muted hover:text-ink-strong flex items-center justify-center text-sm leading-none cursor-pointer">&times;</button>
                        <kbd class="hidden lg:inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-mono text-ink-muted bg-surface border border-hairline/25 rounded">/</kbd>
                        <button type="submit" aria-label="Submit search" class="p-1 text-accent hover:text-accent-soft cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="6.5"/>
                                <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                            </svg>
                        </button>
                    </div>
                </form>

                <div data-global-search-dropdown
                     role="listbox"
                     aria-label="Search suggestions"
                     class="hidden dropdown-elevated absolute left-0 right-0 mt-2 rounded-xl border border-hairline/25 z-50 overflow-hidden shadow-xl max-h-[75vh] overflow-y-auto">
                </div>
            </div>

            <!-- Right Actions: Search (mobile), Create, Notifications, Profile -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button"
                        id="mobileSearchToggle"
                        aria-label="Open search"
                        class="md:hidden min-h-[44px] min-w-[44px] flex items-center justify-center rounded-full text-accent nav-hover-gold transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                    </svg>
                </button>
                @auth
                    <div class="relative">
                        <button type="button"
                                id="createMenuBtn"
                                aria-label="Create post or community"
                                aria-haspopup="menu"
                                aria-expanded="false"
                                class="min-h-[44px] sm:min-h-[36px] inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                            <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">Create</span>
                            <svg class="hidden sm:inline w-3 h-3 opacity-80" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>

                        <div id="createDropdown"
                             role="menu"
                             aria-label="Create menu"
                             class="hidden dropdown-elevated absolute right-0 mt-2 w-60 max-w-[calc(100vw-1rem)] rounded-xl py-1.5 z-50 border border-hairline/25 overflow-hidden shadow-xl">
                            <a href="{{ $createPostUrl }}"
                               role="menuitem"
                               class="flex items-start gap-3 px-3.5 py-2.5 nav-hover-gold transition-colors">
                                <span class="w-7 h-7 rounded-lg bg-surface-alt border border-hairline/25 flex items-center justify-center text-accent shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold text-ink-strong">Create Post</span>
                                    <span class="block text-[11px] text-ink-muted">Share text, links, or images</span>
                                </span>
                            </a>

                            <a href="{{ route('communities.create') }}"
                               role="menuitem"
                               class="flex items-start gap-3 px-3.5 py-2.5 nav-hover-gold transition-colors">
                                <span class="w-7 h-7 rounded-lg bg-surface-alt border border-hairline/25 flex items-center justify-center text-accent shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z"/>
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-semibold text-ink-strong">Create Community</span>
                                    <span class="block text-[11px] text-ink-muted">Start a new space (t/name)</span>
                                </span>
                            </a>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="relative">
                        <button type="button" id="notifBtn" aria-label="Notifications"
                            data-summary-url="{{ route('notifications.summary') }}"
                            class="relative min-h-[44px] min-w-[44px] sm:min-h-[38px] sm:min-w-[38px] flex items-center justify-center rounded-full text-accent nav-hover-gold transition-colors cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                            </svg>
                            <span id="notifBadge"
                                  class="{{ ($navUnreadCount ?? 0) > 0 ? '' : 'hidden' }} absolute top-0.5 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold flex items-center justify-center leading-none">
                                {{ ($navUnreadCount ?? 0) > 99 ? '99+' : ($navUnreadCount ?? 0) }}
                            </span>
                        </button>

                        <div id="notifDropdown" class="hidden dropdown-elevated absolute right-0 mt-2 w-80 max-w-[calc(100vw-1rem)] rounded-xl p-3.5 z-50 text-xs border border-hairline/25">
                            <div class="flex items-center justify-between pb-2 mb-2 border-b border-hairline/20">
                                <p class="font-semibold text-ink-strong">Notifications</p>
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] text-accent hover:underline cursor-pointer">
                                        Mark all read
                                    </button>
                                </form>
                            </div>

                            <p id="notifListEmpty" class="{{ ($navNotifications ?? collect())->isEmpty() ? '' : 'hidden' }} text-ink-muted py-3 text-center">
                                No notifications yet.
                            </p>

                            <div id="notifItems" class="space-y-1.5 max-h-72 overflow-y-auto">
                                @foreach (($navNotifications ?? collect()) as $notif)
                                    @php
                                        $cat = (string) ($notif->data['category'] ?? 'community');
                                        $catLabel = match ($cat) {
                                            'security' => 'Security',
                                            'mod_queue' => 'Mod Queue',
                                            'social' => 'Social',
                                            default => 'Community',
                                        };
                                        $catClass = match ($cat) {
                                            'security' => 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40',
                                            'mod_queue' => 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                                            'social' => 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40',
                                            default => 'bg-accent/15 text-accent border-accent/40',
                                        };
                                    @endphp
                                    <a href="{{ route('notifications.open', $notif->id) }}"
                                       class="block p-2.5 rounded-lg nav-hover-gold transition-colors {{ $notif->read_at === null ? 'bg-surface-alt border border-hairline/25' : '' }}">
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="px-1.5 py-0.5 text-[9px] font-semibold uppercase rounded border {{ $catClass }}">
                                                {{ $catLabel }}
                                            </span>
                                            <span class="font-mono text-[10px] text-ink-muted flex items-center gap-1">
                                                {{ $notif->created_at?->diffForHumans() }}
                                                @if ($notif->read_at === null)
                                                    <span class="w-1.5 h-1.5 rounded-full bg-accent inline-block"></span>
                                                @endif
                                            </span>
                                        </div>
                                        <p class="font-semibold text-ink-strong leading-snug">{{ $notif->data['title'] ?? 'Notification' }}</p>
                                        @if (! empty($notif->data['body']))
                                            <p class="text-ink-muted text-[11px] line-clamp-2 mt-0.5">{{ $notif->data['body'] }}</p>
                                        @endif
                                    </a>
                                @endforeach
                            </div>

                            <div class="pt-2 mt-2 border-t border-hairline/20 text-center">
                                <a href="{{ route('notifications.index') }}" class="text-[11px] font-semibold text-accent hover:underline">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Menu -->
                    <div class="relative">
                        <button type="button" id="profileMenuBtn" aria-label="Profile menu"
                            class="w-9 h-9 rounded-full overflow-hidden bg-accent/15 border border-accent/40 flex items-center justify-center text-accent font-bold text-xs cursor-pointer">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="Profile" class="w-full h-full object-cover">
                            @else
                                <span>{{ $initials }}</span>
                            @endif
                        </button>

                        <div id="profileDropdown" class="hidden dropdown-elevated absolute right-0 mt-2 w-56 max-w-[calc(100vw-1rem)] rounded-xl py-1.5 z-50 text-xs border border-hairline/25 overflow-hidden">
                            <a href="{{ route('users.show', $user) }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-ink-strong nav-hover-gold">
                                <span class="w-7 h-7 rounded-full overflow-hidden bg-accent/15 border border-accent/40 flex items-center justify-center text-accent font-bold text-[11px] shrink-0">
                                    @if ($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="Avatar" class="w-full h-full object-cover">
                                    @else
                                        {{ $initials }}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <p class="font-semibold truncate">{{ $displayName }}</p>
                                        <x-role-badge :is-developer="$user->isDeveloper()" />
                                    </div>
                                    <p class="font-mono text-[11px] text-ink-muted truncate">{{ 'u/' . $cleanUsername }}</p>
                                </div>
                            </a>

                            <a href="{{ route('profile.edit') }}" class="flex items-center justify-between px-3.5 py-2.5 text-ink-strong nav-hover-gold">
                                <span>Edit Profile</span>
                                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </a>

                            <button type="button" id="dropdownThemeToggle"
                                aria-haspopup="dialog"
                                aria-controls="themeModal"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 text-ink-strong nav-hover-gold cursor-pointer">
                                <span>Display Mode</span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span id="dropdownThemeLabel" class="font-mono text-[11px] text-ink-muted">Device</span>
                                    <svg id="themeIconSystem" class="w-4 h-4 text-accent" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="12" rx="2"/>
                                        <path stroke-linecap="round" d="M8 20h8M12 16v4"/>
                                    </svg>
                                    <svg id="themeIconMoon" class="hidden w-4 h-4 text-accent" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                    </svg>
                                    <svg id="themeIconSun" class="hidden w-4 h-4 text-accent" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="4"/>
                                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                    </svg>
                                </span>
                            </button>

                            @if ($user->isDeveloper())
                                <a href="{{ route('dev.index') }}" class="flex items-center justify-between px-3.5 py-2.5 text-cyan-300 badge-role-dev-link nav-hover-gold font-semibold">
                                    <span>Dev Console</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7l5 5-5 5M12 17h6"/>
                                    </svg>
                                </a>
                            @endif

                            <a href="{{ route('settings') }}" class="flex items-center justify-between px-3.5 py-2.5 text-ink-strong nav-hover-gold">
                                <span>Settings</span>
                                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </a>

                            <div class="my-1 border-t border-hairline/15"></div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-3.5 py-2.5 text-danger hover:bg-danger/10 transition-colors cursor-pointer font-medium">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-medium text-accent bg-surface-alt border border-hairline/25 nav-hover-gold transition-colors">
                        Log in
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-bold bg-accent hover:bg-accent-soft text-accent-ink btn-glow">
                        Register
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Mobile Search Overlay -->
    <div id="mobileSearchOverlay"
         role="dialog"
         aria-modal="true"
         aria-label="Search Twinkle"
         class="hidden md:hidden fixed inset-0 z-50 bg-canvas/85 backdrop-blur-sm p-4">
        <div class="max-w-lg mx-auto space-y-2"
             data-global-search-root
             data-suggest-url="{{ route('search.suggest') }}"
             data-search-url="{{ route('search.index') }}">
            <div class="flex items-center gap-2">
                <form action="{{ route('search.index') }}" method="GET" role="search" class="flex-1 home-search-wrap relative rounded-full bg-surface border border-hairline/30 focus-within:border-accent transition-colors flex items-center">
                    <input type="search"
                           name="q"
                           id="searchFeedInputMobile"
                           data-global-search-input
                           value="{{ request()->routeIs('search.index') ? request('q') : '' }}"
                           placeholder="Search communities, users, posts..."
                           autocomplete="off"
                           aria-label="Search communities, users, and posts"
                           class="w-full bg-transparent border-0 text-ink-strong placeholder-ink-muted text-sm pl-4 pr-16 py-2.5 rounded-full focus:outline-none focus:ring-0">
                    <div class="absolute inset-y-0 right-2.5 flex items-center gap-1">
                        <button type="button"
                                data-global-search-clear
                                aria-label="Clear search"
                                class="hidden w-6 h-6 rounded-full text-ink-muted hover:text-ink-strong flex items-center justify-center text-base leading-none cursor-pointer">&times;</button>
                        <button type="submit" aria-label="Submit search" class="p-1.5 text-accent cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="6.5"/>
                                <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                            </svg>
                        </button>
                    </div>
                </form>
                <button type="button"
                        id="closeMobileSearchBtn"
                        aria-label="Close search"
                        class="min-h-[44px] px-3 rounded-lg bg-surface border border-hairline/25 text-xs font-semibold text-ink-strong cursor-pointer">
                    Cancel
                </button>
            </div>

            <div data-global-search-dropdown
                 role="listbox"
                 aria-label="Search suggestions"
                 class="hidden dropdown-elevated rounded-xl border border-hairline/25 overflow-hidden shadow-xl max-h-[75vh] overflow-y-auto">
            </div>
        </div>
    </div>

    <!-- Mobile Slide-Over Drawer Backdrop -->
    <div id="mobileSidebarBackdrop" class="hidden fixed inset-0 z-40 bg-canvas/75 backdrop-blur-xs lg:hidden"></div>

    <!-- Mobile Slide-Over Drawer (hidden on desktop) -->
    <aside id="homeSidebar"
        class="lg:hidden fixed top-0 left-0 z-50 h-[100dvh] w-64 -translate-x-full transition-transform duration-200 ease-out bg-surface border-r border-hairline/20 overflow-y-auto no-scrollbar">
        <x-sidebar-nav
            :active="$active"
            :joined-communities="$sidebarJoinedCommunities ?? collect()"
            :recent-communities="$sidebarRecentCommunities ?? collect()"
            :popular-communities="$sidebarPopularCommunities ?? collect()"
            :mobile="true" />
    </aside>

    <!-- 3-COLUMN SHELL BODY (LEFT SIDEBAR + MAIN CONTENT) -->
    <div class="relative z-10 flex-1 w-full pt-16 flex">
        <aside id="desktopSidebar" aria-label="Sidebar navigation"
            class="hidden lg:flex lg:flex-col shrink-0 w-64 sticky top-16 h-[calc(100dvh-4rem)] bg-surface/95 border-r border-hairline/20 overflow-y-auto no-scrollbar transition-[width,opacity] duration-200 ease-out">
            <x-sidebar-nav
                :active="$active"
                :joined-communities="$sidebarJoinedCommunities ?? collect()"
                :recent-communities="$sidebarRecentCommunities ?? collect()"
                :popular-communities="$sidebarPopularCommunities ?? collect()" />
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 min-w-0 {{ request()->routeIs('messages.*') ? 'pb-0' : 'pb-20 sm:pb-12' }}">
            {{ $slot }}
        </main>
    </div>

    @auth
        <!-- Display Mode Modal -->
        <div id="themeModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="themeModalTitle"
             class="hidden fixed inset-0 z-50 bg-canvas/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="panel-elevated w-full max-w-md rounded-2xl border border-hairline/25 p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="themeModalTitle" class="text-lg font-bold text-ink-strong tracking-tight">Display Mode</h2>
                        <p class="text-xs text-ink-muted mt-0.5">Choose how Twinkle looks on this device.</p>
                    </div>
                    <button type="button" id="closeThemeModalBtn" aria-label="Close display mode modal"
                        class="min-w-[44px] min-h-[44px] w-9 h-9 rounded-full bg-surface-alt border border-hairline/25 text-ink-muted hover:text-accent nav-hover-gold flex items-center justify-center text-xl leading-none font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="space-y-2.5">
                    <button type="button" data-theme-option="system" aria-pressed="false"
                        class="w-full text-left border border-hairline/20 bg-surface-alt rounded-xl p-3.5 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-accent/15 border border-accent/30 flex items-center justify-center text-accent shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="12" rx="2"/>
                                    <path stroke-linecap="round" d="M8 20h8M12 16v4"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <span class="block text-sm font-semibold text-ink-strong">Follow Device</span>
                                <span class="block text-xs text-ink-muted">Matches your browser or OS setting</span>
                            </div>
                        </div>
                        <svg data-theme-check class="hidden w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>

                    <button type="button" data-theme-option="dark" aria-pressed="false"
                        class="w-full text-left border border-hairline/20 bg-surface-alt rounded-xl p-3.5 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-accent/15 border border-accent/30 flex items-center justify-center text-accent shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <span class="block text-sm font-semibold text-ink-strong">Dark Mode</span>
                                <span class="block text-xs text-ink-muted">Midnight Sky · Twinkling stars</span>
                            </div>
                        </div>
                        <svg data-theme-check class="hidden w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>

                    <button type="button" data-theme-option="light" aria-pressed="false"
                        class="w-full text-left border border-hairline/20 bg-surface-alt rounded-xl p-3.5 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-accent/15 border border-accent/30 flex items-center justify-center text-accent shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4"/>
                                    <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <span class="block text-sm font-semibold text-ink-strong">Light Mode</span>
                                <span class="block text-xs text-ink-muted">Daylight Paper · Clean contrast</span>
                            </div>
                        </div>
                        <svg data-theme-check class="hidden w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @endauth

    <!-- Image Lightbox Modal -->
    <div id="imageLightboxModal"
         role="dialog"
         aria-modal="true"
         aria-label="Image viewer"
         class="hidden fixed inset-0 z-50 bg-canvas/90 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="relative max-w-5xl w-full flex flex-col items-center gap-3">
            <div class="w-full flex items-center justify-between gap-3">
                <span id="imageLightboxCounter"
                      class="hidden px-3 py-1 rounded-full bg-surface border border-hairline/25 font-mono text-xs font-semibold text-ink-strong tabular-nums">
                    1 / 1
                </span>
                <button type="button" id="closeImageLightboxBtn" aria-label="Close image preview"
                    class="ml-auto min-w-[44px] min-h-[44px] w-10 h-10 rounded-full bg-surface border border-hairline/25 text-ink-strong hover:text-accent nav-hover-gold flex items-center justify-center text-2xl leading-none font-bold cursor-pointer">
                    &times;
                </button>
            </div>

            <div class="relative w-full flex items-center justify-center">
                <button type="button" id="imageLightboxPrev" aria-label="Previous image"
                    class="hidden absolute left-2 sm:left-4 z-10 min-w-[44px] min-h-[44px] w-10 h-10 rounded-full bg-surface/90 border border-hairline/30 text-ink-strong hover:text-accent nav-hover-gold flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <img id="imageLightboxImg" src="" alt="Enlarged preview"
                    class="max-h-[78vh] w-auto max-w-full object-contain rounded-xl shadow-2xl">

                <button type="button" id="imageLightboxNext" aria-label="Next image"
                    class="hidden absolute right-2 sm:right-4 z-10 min-w-[44px] min-h-[44px] w-10 h-10 rounded-full bg-surface/90 border border-hairline/30 text-ink-strong hover:text-accent nav-hover-gold flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

            <div id="imageLightboxDots" class="hidden items-center justify-center gap-1.5 px-3 py-1.5 rounded-full bg-surface/90 border border-hairline/20"></div>
        </div>
    </div>

    <!-- Global Hover Preview Card -->
    <div id="hoverCard"
         role="dialog"
         aria-hidden="true"
         class="hidden fixed z-50 w-80 max-w-[90vw] panel-elevated rounded-xl border border-hairline/25 overflow-hidden shadow-2xl pointer-events-auto"></div>

    @auth
        <script>
            (function () {
                const page = window.__TWINKLE_MESSENGER_PAGE__ || {};
                window.__TWINKLE_MESSENGER__ = {
                    isMessagesPage: @js(request()->routeIs('messages.*')),
                    initialUnreadCount: typeof page.initialUnreadCount === 'number' ? page.initialUnreadCount : @js((int) ($navUnreadMessagesCount ?? 0)),
                    initialConversations: Array.isArray(page.initialConversations) ? page.initialConversations : [],
                    initialConversationId: page.initialConversationId || null,
                    endpoints: {
                        messagesIndex: @js(route('messages.index')),
                        summary: @js(route('messages.summary')),
                        conversations: @js(route('messages.conversations')),
                        searchUsers: @js(route('messages.users.search')),
                        startDirect: @js(url('/messages/direct/__USERNAME__')),
                        openCommunity: @js(url('/messages/community/__SLUG__')),
                        conversationMessages: @js(url('/messages/conversations/__ID__/messages')),
                        conversationStore: @js(url('/messages/conversations/__ID__/messages')),
                        deleteMessage: @js(url('/messages/__ID__')),
                        blockUser: @js(url('/users/__USERNAME__/block')),
                    },
                };
            })();
        </script>

        @if (! request()->routeIs('messages.*'))
            <x-chat-drawer :initial-unread="$navUnreadMessagesCount ?? 0" />
        @endif

        <!-- Media Crop & Adjust Modal -->
        <div id="mediaCropperModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="mediaCropperTitle"
             class="hidden fixed inset-0 z-[60] bg-canvas/85 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="panel-elevated w-full max-w-xl rounded-2xl border border-hairline/25 p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="mediaCropperTitle" class="text-base font-bold text-ink-strong tracking-tight">Crop &amp; Adjust</h2>
                        <p id="mediaCropperHint" class="text-xs text-ink-muted mt-0.5">Drag to reposition, scroll or slide to zoom.</p>
                    </div>
                    <button type="button" id="closeMediaCropperBtn" aria-label="Close cropper"
                        class="min-w-[40px] min-h-[40px] w-9 h-9 rounded-full bg-surface-alt border border-hairline/25 text-ink-muted hover:text-accent nav-hover-gold flex items-center justify-center text-xl leading-none font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="rounded-xl overflow-hidden border border-hairline/25 bg-canvas">
                    <canvas id="mediaCropperCanvas" class="block w-full touch-none cursor-grab active:cursor-grabbing"></canvas>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <label for="mediaCropperZoom" class="text-xs font-medium text-ink-strong shrink-0">Zoom</label>
                        <input id="mediaCropperZoom" type="range" min="1" max="3" step="0.05" value="1"
                               class="w-full accent-[#E8C97F] cursor-pointer">
                        <span id="mediaCropperZoomVal" class="font-mono text-xs text-ink-muted tabular-nums w-10 text-right">1.0&times;</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-2">
                            <button type="button" id="mediaCropperRotateLeft"
                                class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink-strong hover:text-accent nav-hover-gold cursor-pointer">
                                Rotate -90&deg;
                            </button>
                            <button type="button" id="mediaCropperRotateRight"
                                class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-ink-strong hover:text-accent nav-hover-gold cursor-pointer">
                                Rotate +90&deg;
                            </button>
                            <button type="button" id="mediaCropperReset"
                                class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/20 text-xs font-medium text-ink-muted hover:text-ink-strong cursor-pointer">
                                Reset
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" id="cancelMediaCropperBtn"
                                class="px-4 py-2 rounded-lg text-xs font-medium text-ink border border-hairline/25 nav-hover-gold cursor-pointer">
                                Cancel
                            </button>
                            <button type="button" id="applyMediaCropperBtn"
                                class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                                Apply Crop
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endauth
</div>
