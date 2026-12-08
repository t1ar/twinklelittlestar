@props([
    'active' => '',
    'showStarfield' => true,
])

@php
    $user = auth()->user();
    $rawUsername = $user->username ?? ($user->name ?? 'Username');
    $cleanUsername = ltrim((string) $rawUsername, '@');
    $displayName = $user->name ?? 'Name';
    $avatarUrl = !empty($user?->avatar) ? asset('storage/' . $user->avatar) : asset('img/kapten.png');
@endphp

<div class="min-h-screen w-full bg-[#060914] text-[#C7D2E0] relative flex flex-col">
    @if ($showStarfield)
        <div id="starField" class="night-stars fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>
    @endif

    <!-- TOPBAR FIXED (Selalu ikut saat scroll, shadow ringan) -->
    <header id="homeHeader" class="fixed top-0 left-0 right-0 z-40 w-full h-16 bg-[#0A0D19]/95 backdrop-blur-md shadow-[0_4px_14px_rgba(0,0,0,0.4)] px-4 sm:px-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" id="mobileSidebarToggle" aria-label="Buka menu navigasi"
                class="lg:hidden p-2 rounded-lg text-[#D4B06A] nav-hover-gold cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <!-- Logo -->
            <a href="{{ route('home') }}" class="logo-twinkle text-2xl sm:text-[28px] text-[#FFFFFF] text-glow select-none">
                Twinkle
            </a>
        </div>

        <!-- Search Bar Tengah dengan Sparkle Jelas -->
        <div class="hidden md:block flex-1 max-w-xl mx-auto">
            <div class="home-search-wrap relative w-full rounded-full bg-[#060914] shadow-[inset_0_2px_6px_rgba(0,0,0,0.45)]">
                <input type="text" id="searchFeedInputDesktop" placeholder="Explore the stars..."
                    class="home-search-input w-full bg-transparent text-[#FFFFFF] placeholder-[#C7D2E0]/55 text-xs sm:text-sm pl-4 pr-11 py-2 rounded-full focus:outline-none">
                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-[#D4B06A]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path stroke-linecap="round" d="M15.5 15.5L20 20"/>
                        <path fill="currentColor" stroke="none" d="M18.5 2.5L19.4 4.6L21.5 5.5L19.4 6.4L18.5 8.5L17.6 6.4L15.5 5.5L17.6 4.6Z"/>
                    </svg>
                </span>
            </div>
        </div>

        <!-- Notifikasi & Profile Dropdown (atau Login/Register untuk tamu) -->
        <div class="flex items-center gap-3 shrink-0">
            @auth
                <!-- Notifications -->
                <div class="relative">
                    <button type="button" id="notifBtn" aria-label="Notifications"
                        data-summary-url="{{ route('notifications.summary') }}"
                        class="relative p-2 rounded-full text-[#D4B06A] hover:text-[#F0D79A] nav-hover-gold transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                        </svg>
                        <span id="notifBadge"
                              class="{{ ($navUnreadCount ?? 0) > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#D4B06A] text-[#764E00] text-[10px] font-bold flex items-center justify-center leading-none">
                            {{ ($navUnreadCount ?? 0) > 99 ? '99+' : ($navUnreadCount ?? 0) }}
                        </span>
                    </button>

                    <div id="notifDropdown" class="hidden dropdown-elevated absolute right-0 mt-2 w-80 max-w-[90vw] rounded-xl p-3.5 z-50 text-xs border border-[#D4B06A]/25">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#D4B06A]/30">
                            <p class="font-semibold text-[#FFFFFF]">Notifications</p>
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <button type="submit" class="text-[11px] text-[#F0D79A] hover:underline cursor-pointer">
                                    Mark all read
                                </button>
                            </form>
                        </div>

                        <p id="notifListEmpty" class="{{ ($navNotifications ?? collect())->isEmpty() ? '' : 'hidden' }} text-[#C7D2E0]/55 py-3 text-center">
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
                                        'security' => 'bg-rose-500/15 text-rose-300 border-rose-400/40',
                                        'mod_queue' => 'bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                                        'social' => 'bg-sky-500/15 text-sky-300 border-sky-400/40',
                                        default => 'bg-[#D4B06A]/15 text-[#F0D79A] border-[#D4B06A]/40',
                                    };
                                @endphp
                                <a href="{{ route('notifications.open', $notif->id) }}"
                                   class="block p-2 rounded-lg nav-hover-gold transition-colors {{ $notif->read_at === null ? 'bg-[#060914] border border-[#D4B06A]/25' : '' }}">
                                    <div class="flex items-center justify-between gap-2 mb-0.5">
                                        <span class="px-1.5 py-0.5 text-[9px] font-semibold uppercase rounded border {{ $catClass }}">
                                            {{ $catLabel }}
                                        </span>
                                        <span class="text-[10px] text-[#C7D2E0]/60 flex items-center gap-1">
                                            {{ $notif->created_at?->diffForHumans() }}
                                            @if ($notif->read_at === null)
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#F0D79A] inline-block"></span>
                                            @endif
                                        </span>
                                    </div>
                                    <p class="font-semibold text-[#FFFFFF] leading-snug">{{ $notif->data['title'] ?? 'Notification' }}</p>
                                    @if (! empty($notif->data['body']))
                                        <p class="text-[#C7D2E0]/80 text-[11px] line-clamp-2 mt-0.5">{{ $notif->data['body'] }}</p>
                                    @endif
                                </a>
                            @endforeach
                        </div>

                        <div class="pt-2 mt-2 border-t border-[#D4B06A]/20 text-center">
                            <a href="{{ route('notifications.index') }}" class="text-[11px] font-semibold text-[#F0D79A] hover:underline">
                                View all notifications
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Profile Menu -->
                <div class="relative">
                    <button type="button" id="profileMenuBtn" aria-label="Profile menu"
                        class="w-9 h-9 rounded-full overflow-hidden bg-[#060914] shadow-[0_3px_10px_rgba(0,0,0,0.45)] flex items-center justify-center cursor-pointer">
                        <img src="{{ $avatarUrl }}" alt="Profile"
                            onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                            class="w-full h-full object-cover">
                        <svg class="hidden w-4 h-4 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </button>

                    <div id="profileDropdown" class="hidden dropdown-elevated absolute right-0 mt-2 w-52 rounded-xl py-1.5 z-50 text-xs overflow-hidden">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 text-[#FFFFFF] nav-hover-gold">
                            <img src="{{ $avatarUrl }}" alt="Avatar" class="w-6 h-6 rounded-full object-cover">
                            <span class="font-medium">View Profile</span>
                        </a>

                        <button type="button" id="dropdownThemeToggle"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 text-[#FFFFFF] nav-hover-gold cursor-pointer">
                            <span>Display Mode</span>
                            <!-- Ikon Bulan (Dark Mode) -->
                            <svg id="themeIconMoon" class="w-4 h-4 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                <path fill="currentColor" stroke="none" d="M17.5 3L18.2 4.8L20 5.5L18.2 6.2L17.5 8L16.8 6.2L15 5.5L16.8 4.8Z"/>
                            </svg>
                            <!-- Ikon Matahari (Light Mode) -->
                            <svg id="themeIconSun" class="hidden w-4 h-4 text-[#F0D79A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="4"/>
                                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                            </svg>
                        </button>

                        <a href="{{ route('settings') }}" class="flex items-center justify-between px-3.5 py-2.5 text-[#FFFFFF] nav-hover-gold">
                            <span>Settings</span>
                            <svg class="w-4 h-4 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2.5 text-red-400 hover:bg-red-500/15 transition-colors cursor-pointer font-medium">
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-medium text-[#F0D79A] bg-[#060914] border border-[#D4B06A]/35 nav-hover-gold transition-colors">
                    Log in
                </a>
                <a href="{{ route('register') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] btn-glow transition-all">
                    Register
                </a>
            @endauth
        </div>
    </header>

    <!-- Backdrop Mobile Sidebar -->
    <div id="mobileSidebarBackdrop" class="hidden fixed inset-0 z-40 bg-[#060914]/70 lg:hidden"></div>

    <!-- NAVBAR HOVER OVERLAY ALA IG -->
    <aside id="homeSidebar"
        class="group/nav fixed top-0 lg:top-16 left-0 z-50 lg:z-30 h-screen lg:h-[calc(100vh-4rem)] w-64 lg:w-[74px] lg:hover:w-64 -translate-x-full lg:translate-x-0 transition-all duration-300 ease-out bg-[#0A0D19] shadow-[6px_0_18px_rgba(0,0,0,0.42)] flex flex-col justify-between py-5 px-3 overflow-hidden">

        <div class="space-y-1.5">
            <div class="flex items-center justify-between lg:hidden px-2 pb-3 mb-2">
                <a href="{{ route('home') }}" class="logo-twinkle text-xl text-[#FFFFFF]">Twinkle</a>
                <button type="button" id="closeMobileSidebarBtn" class="w-7 h-7 flex items-center justify-center rounded-md text-[#C7D2E0] hover:text-[#F0D79A] text-xl leading-none cursor-pointer">&times;</button>
            </div>

            <!-- Home -->
            <a href="{{ route('home') }}"
               class="nav-hover-gold flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm {{ ($active === 'home' || request()->routeIs('home')) ? 'bg-[#F0D79A]/15 text-[#F0D79A] font-semibold' : 'text-[#C7D2E0]' }}">
                <svg class="w-5 h-5 shrink-0 {{ ($active === 'home' || request()->routeIs('home')) ? 'text-[#F0D79A]' : 'text-[#D4B06A]' }}" fill="{{ ($active === 'home' || request()->routeIs('home')) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                </svg>
                <span class="whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">Home</span>
            </a>

            <!-- Communities dengan Sparkle Jelas (visible untuk semua) -->
            <a href="{{ route('communities.index') }}"
               class="nav-hover-gold flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm {{ ($active === 'communities' || request()->routeIs('communities.*')) ? 'bg-[#F0D79A]/15 text-[#F0D79A] font-semibold' : 'text-[#C7D2E0]' }}">
                <svg class="w-5 h-5 shrink-0 {{ ($active === 'communities' || request()->routeIs('communities.*')) ? 'text-[#F0D79A]' : 'text-[#D4B06A]' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 9h6M7 13h4m-6 7l3.2-2.8H14a4 4 0 004-4v-3.5a4 4 0 00-4-4H7a4 4 0 00-4 4v3.5a4 4 0 002 3.46V20z"/>
                    <path fill="currentColor" stroke="none" d="M19.5 2L20.5 4.5L23 5.5L20.5 6.5L19.5 9L18.5 6.5L16 5.5L18.5 4.5Z"/>
                </svg>
                <span class="whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">Communities</span>
            </a>

            @auth
                <!-- Notifications -->
                <a href="{{ route('notifications.index') }}"
                   class="nav-hover-gold flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm {{ ($active === 'notifications' || request()->routeIs('notifications.*')) ? 'bg-[#F0D79A]/15 text-[#F0D79A] font-semibold' : 'text-[#C7D2E0]' }}">
                    <svg class="w-5 h-5 shrink-0 {{ ($active === 'notifications' || request()->routeIs('notifications.*')) ? 'text-[#F0D79A]' : 'text-[#D4B06A]' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                    </svg>
                    <span class="whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">Notifications</span>
                </a>

                <!-- Create (+ Community) -->
                <div>
                    <button type="button" id="navCreateToggle"
                        class="nav-hover-gold w-full flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm text-[#C7D2E0] cursor-pointer">
                        <svg class="w-5 h-5 shrink-0 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">Create</span>
                    </button>

                    <div id="navCreateSubmenu" class="create-submenu pl-8 pr-2 space-y-1">
                        <a href="{{ route('communities.create') }}"
                           class="nav-hover-gold flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs text-[#C7D2E0] whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">
                            <svg class="w-3.5 h-3.5 text-[#D4B06A] shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2L14.2 9.8L22 12L14.2 14.2L12 22L9.8 14.2L2 12L9.8 9.8Z"/>
                            </svg>
                            <span>Community</span>
                        </a>
                    </div>
                </div>
            @endauth
        </div>

        <div class="px-3 pt-3">
            <p class="text-[11px] text-[#C7D2E0]/45 whitespace-nowrap lg:opacity-0 lg:group-hover/nav:opacity-100 transition-opacity duration-200">
                Twinkle Little Star by Team Number One
            </p>
        </div>
    </aside>

    <!-- KONTEN UTAMA (pt-16 agar tidak tertutup topbar fixed, lg:pl-[74px] agar tidak digeser sidebar) -->
    <main class="relative z-10 flex-1 w-full pt-16 lg:pl-[74px]">
        {{ $slot }}
    </main>

    <!-- Tombol Mengambang Messages dengan `x` Besar & Mudah Diklik -->
    <div class="fixed bottom-5 right-5 z-30">
        <button type="button" id="floatingMessagesBtn"
            class="dropdown-elevated flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-[#FFFFFF] text-xs font-medium nav-hover-gold cursor-pointer">
            <svg class="w-5 h-5 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 9h6M7 13h4m-6 7l3.2-2.8H14a4 4 0 004-4v-3.5a4 4 0 00-4-4H7a4 4 0 00-4 4v3.5a4 4 0 002 3.46V20z"/>
                <path fill="currentColor" stroke="none" d="M19.5 2L20.5 4.5L23 5.5L20.5 6.5L19.5 9L18.5 6.5L16 5.5L18.5 4.5Z"/>
            </svg>
            <span>Messages</span>
        </button>

        <div id="messagesPopover" class="hidden dropdown-elevated absolute bottom-12 right-0 w-72 rounded-xl p-4 text-xs space-y-2">
            <div class="flex items-center justify-between border-b border-[#D4B06A]/30 pb-2">
                <span class="font-semibold text-[#FFFFFF]">Direct Messages</span>
                <button type="button" id="closeMessagesPopover" aria-label="Tutup Messages"
                    class="w-7 h-7 -mr-1 flex items-center justify-center rounded-lg text-[#C7D2E0] hover:text-[#F0D79A] nav-hover-gold text-xl leading-none font-bold cursor-pointer">
                    &times;
                </button>
            </div>
            <p class="text-[#C7D2E0]/55 py-4 text-center">Nothing here yet...</p>
        </div>
    </div>

    <!-- Modal Perbesar Gambar (Lightbox) -->
    <div id="imageLightboxModal" class="hidden fixed inset-0 z-50 bg-[#060914]/90 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="relative max-w-4xl w-full flex flex-col items-center">
            <button type="button" id="closeImageLightboxBtn" aria-label="Tutup gambar"
                class="self-end mb-2 w-9 h-9 rounded-full bg-[#0A0D19] text-[#FFFFFF] hover:text-[#F0D79A] nav-hover-gold flex items-center justify-center text-2xl leading-none font-bold cursor-pointer">
                &times;
            </button>
            <img id="imageLightboxImg" src="" alt="Preview diperbesar"
                class="max-h-[82vh] w-auto max-w-full object-contain rounded-xl shadow-[0_14px_36px_rgba(0,0,0,0.75)]">
        </div>
    </div>
</div>