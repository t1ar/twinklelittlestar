<?php
    $user = auth()->user();
    $rawUsername = $user->username ?? ($user->name ?? 'user');
    $cleanUsername = ltrim((string) $rawUsername, '@');
    $displayName = $user->name ?? $cleanUsername;
?>php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home — Twinkle</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/homepage.js'])
</head>
<body data-auth-name="{{ $displayName }}" data-auth-username="{{ $cleanUsername }}" class="min-h-screen w-full bg-[#0A1026] relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] transition-colors duration-200">

    <div id="starField" class="night-stars fixed inset-0 pointer-events-none z-[2] overflow-hidden" aria-hidden="true"></div>

    <div class="relative z-10 min-h-screen w-full bg-[#0A1026]/40 flex flex-col">

        <!-- navbar -->
        <header id="homeHeader" class="theme-card sticky top-0 z-30 w-full bg-[#142852]/80 backdrop-blur-md border-b border-[#D4B06A]/35 px-4 sm:px-6 h-16 flex items-center">
            <div class="w-full h-full flex items-center justify-between gap-3 sm:gap-5">
                <div class="flex items-center gap-2.5 h-full shrink-0">
                    <!-- slidebar -->
                    <button type="button" id="mobileSidebarToggle" aria-label="Toggle menu"
                        class="lg:hidden theme-btn-outline p-2 rounded-md text-[#F0D79A] border border-[#D4B06A]/45 hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <a href="{{ url('/homepage') }}" class="inline-flex items-center h-full">
                        <span class="font-borel mt-3 text-2xl sm:text-[26px] leading-none text-[#F0D79A] text-glow select-none">
                            Twinkle
                        </span>
                    </a>
                </div>

                <!-- search bar desktop -->
                <div class="hidden md:block flex-1 max-w-xl mx-auto">
                    <div class="home-search-wrap relative w-full rounded-full bg-[#0A1026]/55 border border-[#D4B06A]/45 transition-all duration-200">
                        <span class="home-search-icon pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#F0D79A]/85">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                            </svg>
                        </span>
                        <input type="text" id="searchFeedInputDesktop" placeholder="ayo explore konstelasi"
                            class="home-search-input w-full bg-transparent text-[#F8F6EE] placeholder-[#C7D2E0]/70 text-xs sm:text-sm pl-10 pr-4 py-1.5 rounded-full focus:outline-none">
                    </div>
                </div>

                <!-- notif & Settings -->
                <div class="flex items-center gap-2 shrink-0">
                    <div class="relative">
                        <button type="button" id="notifBtn" aria-label="Notifications"
                            class="theme-btn-outline relative p-2 rounded-full text-[#F0D79A] border border-[#D4B06A]/40 hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0"/>
                            </svg>
                            <span id="notifDot" class="hidden absolute top-1 right-1 w-2 h-2 rounded-full bg-[#F0D79A]"></span>
                        </button>

                        <div id="notifDropdown" class="hidden theme-card absolute right-0 mt-2 w-64 rounded-xl bg-[#142852]/95 backdrop-blur-md border border-[#D4B06A]/45 shadow-xl p-3 z-40 text-xs space-y-2">
                            <p class="font-semibold text-[#F0D79A]">Notifications</p>
                            <p id="notifListEmpty" class="theme-text-secondary text-[#C7D2E0]">Blom ada notifikasi baru</p>
                            <div id="notifItems" class="space-y-1.5"></div>
                        </div>
                    </div>

                    <div class="relative">
                        <button type="button" id="profileMenuBtn" aria-label="Profile menu"
                            class="theme-btn-outline inline-flex items-center gap-1.5 p-1.5 sm:px-2.5 sm:py-1.5 rounded-full text-xs font-semibold text-[#F0D79A] border border-[#D4B06A]/50 hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer">
                            <span class="w-6 h-6 rounded-full bg-[#0A1026]/80 border border-[#D4B06A]/50 inline-flex items-center justify-center overflow-hidden">
                                <img src="{{ asset('img/kapten.png') }}" alt="Profil" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';" class="w-full h-full object-cover">
                                <svg class="hidden w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </span>
                            <span class="hidden lg:inline">Profile</span>
                        </button>

                        <!-- Profile & Settings terpisah -->
                        <div id="profileDropdown" class="hidden theme-card absolute right-0 mt-2 w-40 rounded-xl bg-[#142852]/95 backdrop-blur-md border border-[#D4B06A]/45 shadow-xl py-1.5 z-40 text-xs">
                            <a href="{{ url('/profile') }}" class="block px-3.5 py-2 text-[#F8F6EE] hover:bg-[#0A1026]/60 hover:text-[#F0D79A] transition-colors">
                                Profile
                            </a>
                            <a href="{{ url('/settings') }}" class="block px-3.5 py-2 text-[#C7D2E0] hover:bg-[#0A1026]/60 hover:text-[#F0D79A] transition-colors">
                                Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- search bar HP -->
        <div class="md:hidden px-4 pt-2.5 pb-1.5">
            <div class="home-search-wrap relative w-full rounded-full bg-[#142852]/70 border border-[#D4B06A]/45 backdrop-blur-md transition-all duration-200">
                <span class="home-search-icon pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#F0D79A]/85">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                    </svg>
                </span>
                <input type="text" id="searchFeedInputMobile" placeholder="ayo explore konstelasi"
                    class="home-search-input w-full bg-transparent text-[#F8F6EE] placeholder-[#C7D2E0]/70 text-xs pl-10 pr-4 py-2 rounded-full focus:outline-none">
            </div>
        </div>

        <!-- backdrop sidebar HP -->
        <div id="mobileSidebarBackdrop" class="hidden fixed inset-0 z-40 bg-[#0A1026]/70 backdrop-blur-[1px] lg:hidden"></div>

        <!-- konten utama-->
        <div class="flex-1 w-full grid grid-cols-1 lg:grid-cols-12 items-start">

            <!-- sidebar HP; desktop kiri -->
            <aside id="homeSidebar" class="fixed lg:sticky top-0 lg:top-16 left-0 z-50 lg:z-10 w-72 max-w-[82vw] lg:w-auto lg:max-w-none h-screen lg:h-auto lg:min-h-[calc(100vh-4rem)] overflow-y-auto lg:col-span-3 xl:col-span-3 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out bg-[#142852]/95 lg:bg-[#0A1026]/35 backdrop-blur-md lg:backdrop-blur-none border-r border-[#D4B06A]/25 p-4 sm:p-5 space-y-4">

                <div class="flex items-center justify-between lg:hidden">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#F0D79A]">Menu</span>
                    <button type="button" id="closeMobileSidebarBtn" aria-label="Close menu"
                        class="theme-btn-outline px-2 py-0.5 rounded text-xs text-[#C7D2E0] border border-[#C7D2E0]/30 cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- name & username -->
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('img/kapten.png') }}"
                         alt="Avatar"
                         onerror="this.style.display='none';"
                         class="w-12 h-12 rounded-full object-cover border border-[#D4B06A]/60 bg-[#0A1026] shrink-0">
                    <div class="min-w-0">
                        <p id="userDisplayName" class="theme-field-value text-base font-bold text-[#F8F6EE] leading-tight truncate"></p>
                        <p id="userHandle" class="theme-text-secondary text-xs text-[#C7D2E0] truncate mt-0.5"></p>
                    </div>
                </div>

                <div class="w-full h-[1px] bg-[#D4B06A]/25"></div>

                <!-- Create Post & Community -->
                <div class="space-y-2">
                    <button type="button" id="openCreatePostBtn"
                        class="w-full py-2.5 px-4 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-xs rounded-md btn-glow transition-all duration-200 cursor-pointer text-left flex items-center justify-between">
                        <span>Create Post</span>
                        <span>+</span>
                    </button>

                    <button type="button" id="openCreateCommunityBtn"
                        class="theme-btn-outline w-full py-2 px-4 rounded-md text-xs font-semibold text-[#F0D79A] border border-[#D4B06A]/50 transition-colors cursor-pointer text-left flex items-center justify-between">
                        <span>Create Community</span>
                        <span>+</span>
                    </button>
                </div>

                <!-- Buat postingan -->
                <form id="createPostForm" method="POST" enctype="multipart/form-data" novalidate class="hidden space-y-2 pt-2.5 border-t border-[#C7D2E0]/15">
                    @csrf
                    <div class="space-y-2">
                        <select id="postCommunitySelect" aria-label="Audience atau Community"
                            class="theme-input rounded-full bg-[#0A1026]/65 border border-[#D4B06A]/55 focus:border-[#F0D79A] text-[#F0D79A] text-[11px] font-semibold px-3 py-1 focus:outline-none cursor-pointer">
                            <option value="" selected>Semua orang</option>
                        </select>

                        <textarea id="postContentInput" rows="3" placeholder="Tulis postingan"
                            class="theme-input w-full bg-transparent border-b border-[#C7D2E0]/35 focus:border-[#F0D79A] text-[#F8F6EE] placeholder-[#C7D2E0]/65 text-xs px-1 py-1.5 focus:outline-none resize-none"></textarea>
                        <p id="postError" class="field-error">Tulis sesuatu atau pilih foto dulu</p>

                        <div id="postImagePreviewWrap" class="hidden relative">
                            <img id="postImagePreview" src="" alt="Preview" class="w-full max-h-40 object-cover rounded-lg border border-[#C7D2E0]/20">
                            <button type="button" id="removePostImageBtn" aria-label="Hapus foto"
                                class="absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-[#0A1026]/85 text-[#F8F6EE] hover:text-[#F0D79A] text-xs font-bold flex items-center justify-center cursor-pointer">
                                &times;
                            </button>
                        </div>

                        <input type="file" id="postImageInput" accept="image/*" class="hidden">

                        <div class="flex items-center justify-between pt-1">
                            <button type="button" id="pickPostImageBtn" aria-label="Foto"
                                class="theme-btn-outline p-1.5 rounded-full text-[#F0D79A] border border-[#D4B06A]/35 hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </button>

                            <div class="flex items-center gap-2">
                                <button type="button" id="cancelPostBtn"
                                    class="theme-btn-outline px-3 py-1 rounded-full text-xs text-[#C7D2E0] border border-[#C7D2E0]/30 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="px-4 py-1 rounded-full text-xs font-bold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] cursor-pointer">
                                    Post
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Community baru -->
                <form id="createCommunityForm" method="POST" novalidate class="hidden space-y-2.5 pt-2 border-t border-[#C7D2E0]/15">
                    @csrf
                    <label for="newCommunityName" class="theme-field-label block text-[11px] font-medium text-[#C7D2E0]">
                        Nama Community
                    </label>
                    <input type="text" id="newCommunityName" placeholder="Nama community"
                        class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-3 py-1.5 focus:outline-none">
                    <p id="communityError" class="field-error">Nama community belum diisi</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="cancelCommunityBtn"
                            class="theme-btn-outline px-3 py-1.5 rounded text-xs text-[#C7D2E0] border border-[#C7D2E0]/30 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-1.5 rounded text-xs font-semibold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] cursor-pointer">
                            Tambah
                        </button>
                    </div>
                </form>

                <div class="w-full h-[1px] bg-[#D4B06A]/25"></div>

                <!-- Feed & Bookmarks -->
                <div class="space-y-1.5">
                    <button type="button" data-filter="all"
                        class="feed-filter-btn w-full text-left px-3.5 py-2 rounded-md text-xs font-semibold bg-[#D4B06A] text-[#0A1026] transition-colors cursor-pointer">
                        All Feed
                    </button>
                    <button type="button" data-filter="bookmarked"
                        class="feed-filter-btn theme-tab-idle w-full text-left px-3.5 py-2 rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer flex items-center justify-between">
                        <span>Bookmarks</span>
                        <span id="bookmarkCountBadge" class="bookmark-badge px-2 py-0.5 text-[11px] font-semibold rounded-full bg-[#0A1026]/65 text-[#F0D79A]">0</span>
                    </button>
                </div>

                <div class="w-full h-[1px] bg-[#D4B06A]/25"></div>

                <!-- Daftar community -->
                <div class="space-y-2">
                    <p class="theme-field-label text-[11px] uppercase tracking-wider font-semibold text-[#F0D79A]">
                        Communities
                    </p>
                    <div id="communityList" class="flex flex-wrap gap-1.5"></div>
                    <p id="emptyCommunityHint" class="theme-text-secondary text-xs text-[#C7D2E0]/75 italic">
                        Blom ada komunitas
                    </p>
                </div>
            </aside>

            <!-- area feed utama -->
            <main class="lg:col-span-9 xl:col-span-9 px-4 pt-2 pb-6 sm:p-6 space-y-4">

                <div id="activeCommunityBanner" class="hidden theme-card bg-[#142852]/55 backdrop-blur-sm border border-[#D4B06A]/45 rounded-xl px-4 py-2.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="text-xs text-[#C7D2E0] shrink-0">Community Feed:</span>
                        <span id="activeCommunityPill" class="community-pill-badge text-xs font-semibold px-3 py-0.5 rounded-full bg-[#D4B06A] text-[#0A1026] truncate"></span>
                    </div>
                    <button type="button" id="clearCommunityFilterBtn"
                        class="theme-btn-outline text-[11px] font-semibold text-[#F0D79A] hover:text-[#0A1026] hover:bg-[#F0D79A] border border-[#D4B06A]/60 px-2.5 py-1 rounded-full transition-colors cursor-pointer shrink-0">
                        All Feed
                    </button>
                </div>

                <!-- Tempat postingan -->
                <div id="feedList" class="space-y-4">
                    <div id="emptyFeedState" class="theme-card bg-[#142852]/45 backdrop-blur-sm border border-[#D4B06A]/25 rounded-xl p-10 text-center space-y-1">
                        <p class="theme-field-value text-sm font-semibold text-[#F8F6EE]">Belum ada postingan</p>
                        <p class="theme-text-secondary text-xs text-[#C7D2E0]">Ayo posting</p>
                    </div>
                </div>

            </main>
        </div>
    </div>
</body>
</html>