<?php
    $user = auth()->user();
    $rawUsername = $user->username ?? ($user->name ?? 'Username');
    $cleanUsername = ltrim((string) $rawUsername, '@');
    $displayName = $user->name ?? 'Name';
    $userBio = $user->bio ?? '';
    $followersCount = method_exists($user, 'followers') ? $user->followers()->count() : 0;
    $followingCount = method_exists($user, 'following') ? $user->following()->count() : 0;
    $userPosts = $posts ?? (method_exists($user, 'posts') ? $user->posts()->latest()->get() : collect());
    $avatarUrl = !empty($user?->avatar) ? asset('storage/' . $user->avatar) : asset('img/kapten.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $displayName }} (@{{ $cleanUsername }}) — Twinkle</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/shell.js', 'resources/js/profile.js'])
</head>
<body class="bg-[#060914] text-[#C7D2E0]">
    <x-twinkle-shell active="profile">
        <!-- HEADER PROFIL (Shadow bersih tanpa outline) -->
        <section class="w-full bg-[#0A0D19] shadow-[0_12px_34px_rgba(0,0,0,0.75)] px-4 sm:px-8 pt-8 pb-0">
            <div class="max-w-xl mx-auto">
                <div class="flex sm:flex-row items-center gap-6">
                    <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full overflow-hidden bg-[#060914] shadow-[0_8px_24px_rgba(0,0,0,0.8)] shrink-0">
                        <img id="profilePageAvatar" src="{{ $avatarUrl }}" alt="{{ $displayName }}"
                            onerror="this.src='{{ asset('img/kapten.png') }}';"
                            class="w-full h-full object-cover">
                    </div>

                    <div class="flex-1 text-center sm:text-left space-y-1.5 min-w-0">
                        <h1 id="profilePageName" class="text-2xl sm:text-3xl font-bold text-[#FFFFFF] tracking-tight truncate">
                            {{ $displayName }}
                        </h1>
                        <p id="profilePageUsername" class="text-sm text-[#C7D2E0]">
                            {{ '@' . $cleanUsername }}
                        </p>

                        <div class="flex items-center justify-center sm:justify-start gap-6 pt-2 text-xs sm:text-sm">
                            <div>
                                <span class="font-bold text-[#FFFFFF]">{{ $followersCount }}</span>
                                <span class="text-[#C7D2E0] ml-1">Followers</span>
                            </div>
                            <div>
                                <span class="font-bold text-[#FFFFFF]">{{ $followingCount }}</span>
                                <span class="text-[#C7D2E0] ml-1">Following</span>
                            </div>
                        </div>
                    </div>
                </div>

                <p id="profilePageBio" class="mt-5 text-xs sm:text-sm text-[#C7D2E0] leading-relaxed max-w-2xl">
                    {{ $userBio ?: 'Bio' }}
                </p>

                <div class="mt-5">
                    <button type="button" id="openEditProfileModalBtn"
                        class="w-full max-w-[600px] py-2.5 rounded-lg bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] font-bold text-xs sm:text-sm btn-glow transition-all cursor-pointer">
                        Edit Profile
                    </button>
                </div>

                <div class="mt-6 grid grid-cols-2 text-center text-xs sm:text-sm font-semibold">
                    <button type="button" data-profile-tab="posts"
                        class="profile-tab py-3 border-b-2 border-[#F0D79A] text-[#FFFFFF] transition-colors cursor-pointer">
                        Posts
                    </button>
                    <button type="button" data-profile-tab="reposts"
                        class="profile-tab py-3 border-b-2 border-transparent text-[#C7D2E0]/70 hover:text-[#F0D79A] transition-colors cursor-pointer">
                        Reposts
                    </button>
                </div>
            </div>
        </section>

        <!-- KONTEN TAB POSTS & REPOSTS -->
        <section class="max-w-3xl mx-auto px-4 sm:px-8 py-6">
            <div id="profilePostsPanel" class="space-y-4">
                @forelse ($userPosts as $post)
                    <article class="panel-elevated rounded-xl p-5 space-y-3 relative">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#FFFFFF] truncate">{{ $displayName }}</p>
                                    @if (!empty($post->community))
                                        <p class="text-[11px] text-[#D4B06A]">t/{{ $post->community->name }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-xs text-[#C7D2E0]/70">{{ $post->created_at?->diffForHumans(null, true, true) ?? 'now' }}</span>
                                <div class="relative">
                                    <button type="button" class="profile-post-more p-1 rounded-full text-[#C7D2E0] hover:text-[#F0D79A] nav-hover-gold cursor-pointer" aria-label="Post options">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                            <circle cx="12" cy="5" r="1.8"/>
                                            <circle cx="12" cy="12" r="1.8"/>
                                            <circle cx="12" cy="19" r="1.8"/>
                                        </svg>
                                    </button>
                                    <div class="profile-post-menu hidden absolute right-0 mt-1 w-32 rounded-lg bg-[#0A0D19] shadow-[0_12px_30px_rgba(0,0,0,0.85)] py-1 z-30 text-xs overflow-hidden">
                                        <button type="button" class="edit-post-demo w-full text-left px-3.5 py-2 text-[#FFFFFF] nav-hover-gold cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Hapus postingan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full text-left px-3.5 py-2 text-red-400 hover:bg-red-500/15 cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (!empty($post->title))
                            <h2 class="text-sm sm:text-base font-semibold text-[#FFFFFF]">{{ $post->title }}</h2>
                        @endif

                        @if (!empty($post->body))
                            <p class="text-xs sm:text-sm text-[#C7D2E0] leading-relaxed whitespace-pre-line">{{ $post->body }}</p>
                        @endif

                        @if (!empty($post->image))
                            <img src="{{ asset('storage/' . $post->image) }}" alt="Post media" class="w-full max-h-80 object-cover rounded-lg">
                        @endif
                    </article>
                @empty
                    <div class="panel-elevated rounded-xl min-h-[260px] flex items-center justify-center p-8 max-w-[600px] mx-auto px-3 sm:px-0 py-6 space-y-4">
                        <p class="text-sm text-[#C7D2E0]/55">No post here yet...</p>
                    </div>
                @endforelse
            </div>

            <div id="profileRepostsPanel" class="hidden">
                <div class="panel-elevated rounded-xl min-h-[260px] flex items-center justify-center p-8 max-w-[600px] mx-auto px-3 sm:px-0 py-6 space-y-4">
                    <p class="text-sm text-[#C7D2E0]/55">No repost here yet...</p>
                </div>
            </div>
        </section>

        <!-- MODAL EDIT PROFILE (Tanpa outline, pakai shadow) -->
        <div id="editProfileModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#060914]/85 px-4">
            <div class="w-full max-w-md panel-elevated rounded-xl p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-[#D4B06A]/30 pb-3">
                    <h3 class="text-base font-bold text-[#FFFFFF]">Edit Profile</h3>
                    <button type="button" id="closeEditProfileModalBtn" class="text-[#C7D2E0] hover:text-[#F0D79A] text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <form id="profileModalForm" class="space-y-3.5">
                    <div class="flex items-center gap-4">
                        <img id="modalAvatarPreview" src="{{ $avatarUrl }}" alt="Preview" class="w-16 h-16 rounded-full object-cover shadow-md">
                        <div>
                            <label for="modalAvatarInput" class="inline-block px-3 py-1.5 rounded-md text-xs font-semibold bg-[#060914] text-[#F0D79A] nav-hover-gold cursor-pointer">
                                Change Photo
                            </label>
                            <input type="file" id="modalAvatarInput" accept="image/*" class="hidden">
                        </div>
                    </div>

                    <div>
                        <label for="modalDisplayName" class="block text-xs font-medium text-[#C7D2E0] mb-1">Name</label>
                        <input type="text" id="modalDisplayName" value="{{ $displayName }}"
                            class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                    </div>

                    <div>
                        <label for="modalUsername" class="block text-xs font-medium text-[#C7D2E0] mb-1">Username</label>
                        <input type="text" id="modalUsername" value="{{ $cleanUsername }}"
                            class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="modalBio" class="block text-xs font-medium text-[#C7D2E0]">Bio</label>
                            <span id="bioCharCount" class="text-[11px] text-[#C7D2E0]/60">0 / 150</span>
                        </div>
                        <textarea id="modalBio" rows="3" maxlength="150" placeholder="Tell other stars about yourself..."
                            class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none resize-none">{{ $userBio }}</textarea>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2.5">
                        <button type="button" id="cancelEditProfileModalBtn"
                            class="px-4 py-1.5 rounded-md text-xs font-medium text-[#C7D2E0] bg-[#060914] hover:text-[#FFFFFF] cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit"
                            class="px-5 py-1.5 rounded-md text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] btn-glow cursor-pointer">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </x-twinkle-shell>
</body>
</html>