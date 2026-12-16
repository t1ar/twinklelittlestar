<x-app-layout>
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 border border-danger/40 px-4 py-3 text-xs text-danger space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Public User Profile Banner Header -->
        <section x-data="{ mediaModalOpen: false }"
                 @keydown.escape.window="mediaModalOpen = false"
                 class="panel-elevated rounded-xl border border-hairline/20 overflow-hidden">
            <div class="relative h-36 sm:h-48 w-full bg-gradient-to-br from-surface-alt via-canvas to-accent/20 overflow-hidden">
                @if ($profileUser->banner_url)
                    <img src="{{ $profileUser->banner_url }}"
                         alt="{{ $profileUser->name }} banner"
                         class="w-full h-full object-cover" />
                @endif

                @if ($isOwnProfile)
                    <button type="button"
                            @click="mediaModalOpen = true"
                            class="absolute top-3 right-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-canvas/80 hover:bg-canvas text-ink-strong border border-hairline/30 text-xs font-semibold backdrop-blur-xs transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h2l1.5-2h7L17 7h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <circle cx="12" cy="13" r="3"/>
                        </svg>
                        <span>Edit Banner / Avatar</span>
                    </button>
                @endif
            </div>

            <div class="px-5 sm:px-6 pb-5 sm:pb-6 flex flex-wrap justify-between items-end gap-4">
                <div class="flex items-end gap-4 min-w-0">
                    <div class="relative -mt-10 sm:-mt-12 shrink-0">
                        <x-avatar :src="$profileUser->avatar_url" :name="$profileUser->name" size="xl" shape="circle" class="ring-4 ring-surface bg-surface" />
                        @if ($isOwnProfile)
                            <button type="button"
                                    @click="mediaModalOpen = true"
                                    aria-label="Edit avatar and banner"
                                    class="absolute -bottom-0.5 -right-0.5 w-7 h-7 rounded-full bg-surface border border-hairline/35 text-accent hover:bg-surface-alt flex items-center justify-center shadow-md cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 14.536a4 4 0 01-1.414.949L7 17l1.515-4.122A4 4 0 019 11z"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    <div class="min-w-0 pt-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-bold text-xl sm:text-2xl text-ink-strong tracking-tight leading-tight">{{ $profileUser->name }}</h1>
                            <x-role-badge :is-developer="$profileUser->isDeveloper()" />
                            <span class="font-mono text-xs text-ink-muted">{{ 'u/' . ltrim((string) $profileUser->username, '@') }}</span>
                        </div>
                        @if ($profileUser->bio)
                            <p class="text-sm text-ink mt-1 max-w-[65ch]">{{ $profileUser->bio }}</p>
                        @endif
                        <div class="mt-2 inline-flex items-center gap-1.5 text-xs text-ink-muted">
                            <svg class="w-3.5 h-3.5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c1.2 1.2 1.2 2.8 0 4-1.2-1.2-1.2-2.8 0-4zM5 12h14v7a2 2 0 01-2 2H7a2 2 0 01-2-2v-7zm2 0V9a2 2 0 012-2h6a2 2 0 012 2v3"/>
                            </svg>
                            <span>Cake Day:</span>
                            <time datetime="{{ $profileUser->created_at?->toIso8601String() }}" data-local-time="{{ $profileUser->created_at?->toIso8601String() }}" data-local-format="date" class="font-mono text-ink-strong">{{ $profileUser->created_at?->format('M j, Y') }}</time>
                        </div>
                    </div>
                </div>

                @if ($isOwnProfile)
                    <a href="{{ route('profile.edit') }}"
                       class="px-4 py-2 bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold transition-colors">
                        Edit Profile
                    </a>
                @elseif (auth()->check())
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($canMessageUser)
                            <button type="button"
                                    x-data
                                    @click="$store.messenger.openDirect(@js($profileUser->username))"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                                </svg>
                                <span>Message</span>
                            </button>
                        @else
                            <button type="button"
                                    disabled
                                    title="{{ $isBlockedByViewer ? 'Unblock user to message' : ($isBlockingViewer ? 'Cannot message this user' : 'Direct messages disabled') }}"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-surface-alt border border-hairline/20 text-ink-muted text-xs font-semibold rounded-lg opacity-60 cursor-not-allowed">
                                <span>{{ $isBlockedByViewer ? 'Blocked' : 'DMs Unavailable' }}</span>
                            </button>
                        @endif

                        @if ($isBlockedByViewer)
                            <form method="POST" action="{{ route('users.unblock', $profileUser) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3.5 py-2 bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                    Unblock
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('users.block', $profileUser) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-2 bg-surface-alt border border-hairline/25 text-danger text-xs font-semibold rounded-lg hover:border-danger/40 transition-colors cursor-pointer">
                                    Block
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            @if ($isOwnProfile)
                <!-- Quick Profile Media Upload Modal -->
                <div x-show="mediaModalOpen"
                     x-transition.opacity.duration.150ms
                     style="display: none;"
                     role="dialog"
                     aria-modal="true"
                     aria-label="Update profile banner and avatar"
                     @click.self="mediaModalOpen = false"
                     class="fixed inset-0 z-50 bg-canvas/80 backdrop-blur-sm flex items-center justify-center p-4">
                    <div class="panel-elevated w-full max-w-md rounded-2xl border border-hairline/25 p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-ink-strong">Update Profile Media</h2>
                            <button type="button" @click="mediaModalOpen = false" aria-label="Close modal"
                                class="w-8 h-8 rounded-full bg-surface-alt border border-hairline/25 text-ink-muted hover:text-accent flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
                        </div>

                        <form method="POST" action="{{ route('profile.media.update') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="quick_user_avatar" class="block text-xs font-medium text-ink-strong mb-1">Profile Picture</label>
                                <input id="quick_user_avatar" name="avatar" type="file" data-crop-kind="user-avatar" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold hover:file:bg-accent/10" />
                                <p class="text-[11px] text-ink-muted mt-1">Optimal: 256×256 px (1:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="quick_user_avatar" class="hidden mt-2 flex items-center gap-2.5 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped avatar preview" class="w-10 h-10 rounded-full object-cover border border-accent/35">
                                    <span data-crop-meta class="font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($profileUser->avatar)
                                    <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_avatar" value="1" data-crop-remove-for="quick_user_avatar" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                        <span>Remove current profile picture</span>
                                    </label>
                                @endif
                            </div>

                            <div>
                                <label for="quick_user_banner" class="block text-xs font-medium text-ink-strong mb-1">Profile Banner</label>
                                <input id="quick_user_banner" name="banner" type="file" data-crop-kind="banner" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold hover:file:bg-accent/10" />
                                <p class="text-[11px] text-ink-muted mt-1">Optimal: 1200×300 px (4:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="quick_user_banner" class="hidden mt-2 space-y-1 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped banner preview" class="w-full h-14 rounded object-cover border border-accent/35">
                                    <span data-crop-meta class="block font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($profileUser->banner)
                                    <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_banner" value="1" data-crop-remove-for="quick_user_banner" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                        <span>Remove current banner</span>
                                    </label>
                                @endif
                            </div>

                            <div class="flex justify-end gap-2 pt-2 border-t border-hairline/15">
                                <button type="button" @click="mediaModalOpen = false"
                                        class="px-4 py-2 rounded-lg text-xs font-medium text-ink border border-hairline/25 nav-hover-gold cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit"
                                        class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                                    Save
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </section>

        @if (session('status'))
            <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_270px] xl:grid-cols-[1fr_300px] gap-6">
            <div class="space-y-4 min-w-0">
                <x-feed-toolbar :view-mode="$viewMode" :per-page="$perPage" />

                @forelse ($posts as $post)
                    <x-post-card
                        :post="$post"
                        :view-mode="$viewMode"
                        :user-vote="$postVotes[$post->id] ?? 0"
                        :can-vote="auth()->check() && ! isset($bannedCommunityIds[$post->community_id])"
                        :show-community="true"
                        :poll-data="$pollPayloads[$post->id] ?? null" />
                @empty
                    <div class="panel-elevated p-10 rounded-xl border border-hairline/20 text-center space-y-2">
                        <svg class="w-7 h-7 text-accent/75 mx-auto" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z"/>
                        </svg>
                        <p class="text-sm text-ink-muted">No visible posts yet.</p>
                    </div>
                @endforelse

                <div>
                    {{ $posts->links() }}
                </div>
            </div>

            <aside class="lg:sticky lg:top-20 self-start space-y-4">
                <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-4">
                    <div class="flex items-center gap-3">
                        <x-avatar :src="$profileUser->avatar_url" :name="$profileUser->name" size="md" shape="circle" />
                        <div class="min-w-0">
                            <p class="font-semibold text-ink-strong truncate">{{ $profileUser->name }}</p>
                            <p class="font-mono text-xs text-ink-muted truncate">{{ 'u/' . ltrim((string) $profileUser->username, '@') }}</p>
                        </div>
                    </div>

                    @if ($profileUser->bio)
                        <p class="text-xs text-ink leading-relaxed">{{ $profileUser->bio }}</p>
                    @endif

                    <div class="border-y border-hairline/15 py-3 grid grid-cols-2 gap-3">
                        <div>
                            <div class="font-mono text-base font-bold text-ink-strong tabular-nums">{{ number_format($posts->total()) }}</div>
                            <div class="text-[11px] text-ink-muted">Posts</div>
                        </div>
                        <div>
                            <div class="font-mono text-base font-bold text-ink-strong tabular-nums">{{ number_format($totalKarma) }}</div>
                            <div class="text-[11px] text-ink-muted">Karma</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Cake Day</span>
                        <time datetime="{{ $profileUser->created_at?->toIso8601String() }}" data-local-time="{{ $profileUser->created_at?->toIso8601String() }}" data-local-format="date" class="font-mono text-ink-strong">{{ $profileUser->created_at?->format('M j, Y') }}</time>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
