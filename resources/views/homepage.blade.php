<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/homepage.js'])
</head>
<body class="min-h-screen w-full bg-[#142852] relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] py-6 px-4 sm:px-6 transition-colors duration-200">

    <div class="night-stars hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-14 left-[10%] w-1 h-1 bg-[#F0D79A] rounded-full opacity-70 animate-pulse"></div>
        <div class="absolute top-28 right-24 w-1.5 h-1.5 bg-[#F8F6EE] rounded-full opacity-60 animate-pulse"></div>
        <div class="absolute bottom-24 left-[18%] w-1 h-1 bg-[#C7D2E0] rounded-full opacity-50"></div>
        <div class="absolute top-1/2 right-16 w-1 h-1 bg-[#F0D79A] rounded-full opacity-80 animate-pulse"></div>

        <div class="star-lane" style="top: 12%; left: 16%;">
            <div class="shooting-line" style="animation-delay: 0.5s;"></div>
        </div>
        <div class="star-lane" style="top: 22%; left: 88%;">
            <div class="shooting-line" style="animation-delay: 2.1s;"></div>
        </div>
        <div class="star-lane" style="top: 60%; left: 92%;">
            <div class="shooting-line" style="animation-delay: 1.3s;"></div>
        </div>
    </div>

    <div class="relative z-10 w-full max-w-6xl mx-auto space-y-5">

        <header id="homeHeader" class="theme-card bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] shadow-[0_14px_35px_rgba(10,16,38,0.75)] border border-[#D4B06A]/35 rounded-xl px-5 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('img/little_star.png') }}"
                     alt="Logo"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                     class="h-9 w-auto object-contain">
                <div class="hidden w-9 h-9 bg-[#C7D2E0] text-[#0A1026] font-semibold text-xs items-center justify-center rounded-sm">
                    logo
                </div>
                <h1 class="theme-heading text-lg md:text-xl font-bold text-[#F8F6EE] text-glow tracking-wide">
                    Twinkle Little Star
                </h1>
            </div>

            <a href="{{ url('/settings') }}"
               class="theme-btn-outline inline-flex items-center text-xs font-semibold text-[#F0D79A] hover:text-[#0A1026] hover:bg-[#F0D79A] border border-[#D4B06A] px-3.5 py-2 rounded-md transition-colors">
                Settings
            </a>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <aside class="lg:col-span-4 space-y-4">
                <div class="theme-card bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] border border-[#D4B06A]/35 rounded-xl p-5 space-y-4">

                    <!-- name & username -->
                    <div class="flex items-center gap-3.5">
                        <img src="{{ asset('img/kapten.png') }}"
                             alt="Avatar"
                             onerror="this.style.display='none';"
                             class="w-12 h-12 rounded-full object-cover border border-[#D4B06A]/60 bg-[#0A1026] shrink-0">
                        <div class="min-w-0">
                            <p id="userDisplayName" class="theme-field-value text-lg font-bold text-[#F8F6EE] leading-tight truncate"></p>
                            <p id="userHandle" class="theme-text-secondary text-xs text-[#C7D2E0] truncate mt-0.5"></p>
                        </div>
                    </div>

                    <div class="w-full h-[1px] bg-[#D4B06A]/30"></div>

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
                    <form id="createPostForm" method="POST" novalidate class="hidden space-y-2.5 pt-2 border-t border-[#C7D2E0]/15">
                        @csrf
                        <label for="postCommunitySelect" class="theme-field-label block text-[11px] font-medium text-[#C7D2E0]">
                            Community
                        </label>
                        <select id="postCommunitySelect"
                            class="theme-input w-full bg-[#0A1026]/65 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-3 py-1.5 focus:outline-none">
                            <option value="">Tanpa Community</option>
                        </select>

                        <label for="postContentInput" class="theme-field-label block text-[11px] font-medium text-[#C7D2E0]">
                            Isi Postingan
                        </label>
                        <textarea id="postContentInput" rows="3" placeholder="Tulis postingan..."
                            class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-3 py-1.5 focus:outline-none resize-none"></textarea>
                        <p id="postError" class="field-error">Tulis dulu isi postingannya ya.</p>

                        <div class="flex justify-end gap-2">
                            <button type="button" id="cancelPostBtn"
                                class="theme-btn-outline px-3 py-1.5 rounded text-xs text-[#C7D2E0] border border-[#C7D2E0]/30 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-4 py-1.5 rounded text-xs font-semibold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] cursor-pointer">
                                Post
                            </button>
                        </div>
                    </form>

                    <!-- Community baru -->
                    <form id="createCommunityForm" method="POST" novalidate class="hidden space-y-2.5 pt-2 border-t border-[#C7D2E0]/15">
                        @csrf
                        <label for="newCommunityName" class="theme-field-label block text-[11px] font-medium text-[#C7D2E0]">
                            Nama Community
                        </label>
                        <input type="text" id="newCommunityName" placeholder="Nama community..."
                            class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-3 py-1.5 focus:outline-none">
                        <p id="communityError" class="field-error">Nama community belum diisi.</p>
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

                    <div class="w-full h-[1px] bg-[#D4B06A]/30"></div>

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

                    <div class="w-full h-[1px] bg-[#D4B06A]/30"></div>

                    <!-- Daftar community diikuti -->
                    <div class="space-y-2">
                        <p class="theme-field-label text-[11px] uppercase tracking-wider font-semibold text-[#F0D79A]">
                            Communities
                        </p>
                        <ul id="communityList" class="space-y-1"></ul>
                        <p id="emptyCommunityHint" class="theme-text-secondary text-xs text-[#C7D2E0]/75 italic">
                            Belum ada community.
                        </p>
                    </div>
                </div>
            </aside>

            <!-- Search bar & postingan -->
            <main class="lg:col-span-8 space-y-4">
                <!-- Search bar -->
                <div class="home-search-wrap relative w-full rounded-full bg-[#0A1026]/35 border border-[#D4B06A]/45 backdrop-blur-md transition-all duration-200">
                    <span class="home-search-icon pointer-events-none absolute inset-y-0 left-4 flex items-center text-[#F0D79A]/85">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/>
                        </svg>
                    </span>
                    <input type="text" id="searchFeedInput" placeholder="ayo explore konstelasi"
                        class="home-search-input w-full bg-transparent text-[#F8F6EE] placeholder-[#C7D2E0]/70 text-sm pl-11 pr-4 py-2.5 rounded-full focus:outline-none">
                </div>

                <!-- Tempat postingan -->
                <div id="feedList" class="space-y-4">
                    <div id="emptyFeedState" class="theme-card bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] border border-[#C7D2E0]/20 rounded-xl p-10 text-center space-y-1">
                        <p class="theme-field-value text-sm font-semibold text-[#F8F6EE]">Belum ada postingan</p>
                        <p class="theme-text-secondary text-xs text-[#C7D2E0]">Klik Create Post di menu kiri untuk mulai memposting.</p>
                    </div>
                </div>

            </main>
        </div>
    </div>
</body>
</html>