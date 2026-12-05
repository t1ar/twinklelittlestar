<?php
    $user = auth()->user();
    $rawUsername = $user->username ?? ($user->name ?? 'user');
    $cleanUsername = ltrim((string) $rawUsername, '@');
    $displayName = $user->name ?? $cleanUsername;
?>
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
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/shell.js', 'resources/js/homepage.js'])
</head>
<body data-auth-name="{{ $displayName }}" data-auth-username="{{ $cleanUsername }}" class="bg-[#060914] text-[#C7D2E0]">
    <x-twinkle-shell active="home">
        <div class="w-full max-w-[600px] mx-auto px-3 sm:px-0 py-6 space-y-4">
            <!-- Bar Aksi Cepat Feed & Filter (Tanpa Outline, Pakai Shadow) -->
            <div class="panel-elevated rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button type="button" data-filter="all"
                        class="feed-filter-btn px-4 py-1.5 rounded-full text-xs font-bold bg-[#D4B06A] text-[#764E00] transition-colors cursor-pointer">
                        All Feed
                    </button>
                    <button type="button" data-filter="bookmarked"
                        class="feed-filter-btn nav-hover-gold px-4 py-1.5 rounded-full text-xs font-medium text-[#C7D2E0] bg-[#060914] transition-colors cursor-pointer flex items-center gap-2">
                        <span>Bookmarks</span>
                        <span id="bookmarkCountBadge" class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#0A0D19] text-[#F0D79A]">0</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="openCreateCommunityBtn"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-[#F0D79A] bg-[#060914] nav-hover-gold transition-colors cursor-pointer">
                        + Community
                    </button>
                    <button type="button" id="openCreatePostBtn"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] btn-glow transition-all cursor-pointer">
                        + Create Post
                    </button>
                </div>
            </div>

            <!-- Form Create Post -->
            <form id="createPostForm" method="POST" enctype="multipart/form-data" novalidate class="hidden panel-elevated rounded-xl p-5 space-y-3">
                @csrf
                <div class="flex items-center justify-between">
                    <select id="postCommunitySelect" aria-label="Audience atau Community"
                        class="rounded-full bg-[#060914] text-[#F0D79A] text-xs font-semibold px-3.5 py-1.5 focus:outline-none cursor-pointer">
                        <option value="" selected>Semua orang</option>
                    </select>
                </div>

                <textarea id="postContentInput" rows="3" placeholder="Tulis postingan..."
                    class="w-full bg-[#060914] border-b border-[#D4B06A]/55 focus:border-[#F0D79A] text-[#FFFFFF] placeholder-[#C7D2E0]/55 text-sm px-3 py-2 rounded-t-md focus:outline-none resize-none"></textarea>
                <p id="postError" class="field-error">Tulis sesuatu atau pilih foto dulu</p>

                <div id="postImagePreviewWrap" class="hidden relative">
                    <img id="postImagePreview" src="" alt="Preview" class="w-full max-h-60 object-cover rounded-lg">
                    <button type="button" id="removePostImageBtn" aria-label="Hapus foto"
                        class="absolute top-2 right-2 w-6 h-6 rounded-full bg-[#060914]/90 text-[#FFFFFF] hover:text-[#F0D79A] text-xs font-bold flex items-center justify-center cursor-pointer">
                        &times;
                    </button>
                </div>
                <input type="file" id="postImageInput" accept="image/*" class="hidden">

                <div class="flex items-center justify-between pt-1">
                    <button type="button" id="pickPostImageBtn" aria-label="Foto"
                        class="p-2 rounded-full text-[#F0D79A] bg-[#060914] nav-hover-gold transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" id="cancelPostBtn"
                            class="px-3.5 py-1.5 rounded-full text-xs text-[#C7D2E0] bg-[#060914] hover:text-[#FFFFFF] cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-1.5 rounded-full text-xs font-bold bg-[#D4B06A] text-[#764E00] hover:bg-[#F0D79A] cursor-pointer">
                            Post
                        </button>
                    </div>
                </div>
            </form>

            <!-- Form Create Community -->
            <form id="createCommunityForm" method="POST" novalidate class="hidden panel-elevated rounded-xl p-5 space-y-3">
                @csrf
                <label for="newCommunityName" class="block text-xs font-semibold text-[#FFFFFF]">Nama Community</label>
                <input type="text" id="newCommunityName" placeholder="Nama community"
                    class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                <p id="communityError" class="field-error">Nama community belum diisi</p>
                <div class="flex justify-end gap-2">
                    <button type="button" id="cancelCommunityBtn"
                        class="px-3.5 py-1.5 rounded text-xs text-[#C7D2E0] bg-[#060914] cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-1.5 rounded text-xs font-bold bg-[#D4B06A] text-[#764E00] hover:bg-[#F0D79A] cursor-pointer">
                        Tambah
                    </button>
                </div>
            </form>

            <!-- Daftar Pill Communities -->
            <div class="panel-elevated rounded-xl px-4 py-3.5 flex flex-wrap items-center gap-2">
                <span class="text-[11px] uppercase tracking-wider font-semibold text-[#F0D79A] mr-1">Communities:</span>
                <div id="communityList" class="flex flex-wrap gap-1.5"></div>
                <p id="emptyCommunityHint" class="text-xs text-[#C7D2E0]/60 italic">Blom ada komunitas</p>
            </div>

            <!-- Banner Filter Community Aktif -->
            <div id="activeCommunityBanner" class="hidden panel-elevated rounded-xl px-4 py-2.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs text-[#C7D2E0]">Community Feed:</span>
                    <span id="activeCommunityPill" class="text-xs font-bold px-3 py-0.5 rounded-full bg-[#D4B06A] text-[#764E00] truncate"></span>
                </div>
                <button type="button" id="clearCommunityFilterBtn"
                    class="text-[11px] font-semibold text-[#F0D79A] bg-[#060914] px-2.5 py-1 rounded-full nav-hover-gold cursor-pointer">
                    All Feed
                </button>
            </div>

            <!-- Area Postingan -->
            <div id="feedList" class="space-y-4">
                <div id="emptyFeedState" class="panel-elevated rounded-xl p-10 text-center space-y-1">
                    <p class="text-sm font-semibold text-[#FFFFFF]">Belum ada postingan</p>
                    <p class="text-xs text-[#C7D2E0]">Ayo posting</p>
                </div>
            </div>
        </div>
    </x-twinkle-shell>
</body>
</html>