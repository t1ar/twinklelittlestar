<x-app-layout active="communities">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 border border-danger/40 px-4 py-3 text-xs text-danger space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Stitch Community Banner Header -->
        <section x-data="{ mediaModalOpen: false }"
                 @keydown.escape.window="mediaModalOpen = false"
                 class="panel-elevated rounded-xl border border-hairline/20 overflow-hidden">
            <!-- Banner -->
            <div class="relative h-36 sm:h-48 w-full bg-gradient-to-br from-surface-alt via-canvas to-accent/20 overflow-hidden">
                @if ($community->banner_url)
                    <img src="{{ $community->banner_url }}"
                         alt="t/{{ $community->name }} banner"
                         class="w-full h-full object-cover" />
                @endif

                @if ($isAdmin)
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

            <!-- Overlapping Avatar + Title + Actions -->
            <div class="px-5 sm:px-6 pb-5 sm:pb-6 flex flex-wrap justify-between items-end gap-4">
                <div class="flex items-end gap-4 min-w-0">
                    <div class="relative -mt-10 sm:-mt-12 shrink-0">
                        <x-avatar :src="$community->avatar_url" :name="$community->name" size="xl" shape="rounded" class="ring-4 ring-surface bg-surface" />
                        @if ($isAdmin)
                            <button type="button"
                                    @click="mediaModalOpen = true"
                                    aria-label="Edit community avatar and banner"
                                    class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-surface border border-hairline/35 text-accent hover:bg-surface-alt flex items-center justify-center shadow-md cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 14.536a4 4 0 01-1.414.949L7 17l1.515-4.122A4 4 0 019 11z"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    <div class="min-w-0 pt-2">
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

                        @if ($canAccessChat)
                            <button type="button"
                                    x-data
                                    @click="$store.messenger.openCommunity(@js($community->slug))"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-surface-alt border border-hairline/30 text-accent text-sm font-semibold rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                                </svg>
                                <span>Community Chat</span>
                            </button>
                        @endif

                        @if ($canCreatePost)
                            <a href="{{ route('posts.create', $community) }}"
                               class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow">
                                New post
                            </a>
                        @endif
                    </div>
                @endauth
            </div>

            @if ($isAdmin)
                <!-- Quick Branding Upload Modal -->
                <div x-show="mediaModalOpen"
                     x-transition.opacity.duration.150ms
                     style="display: none;"
                     role="dialog"
                     aria-modal="true"
                     aria-label="Update community banner and avatar"
                     @click.self="mediaModalOpen = false"
                     class="fixed inset-0 z-50 bg-canvas/80 backdrop-blur-sm flex items-center justify-center p-4">
                    <div class="panel-elevated w-full max-w-md rounded-2xl border border-hairline/25 p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-ink-strong">Update Community Branding</h2>
                            <button type="button" @click="mediaModalOpen = false" aria-label="Close modal"
                                class="w-8 h-8 rounded-full bg-surface-alt border border-hairline/25 text-ink-muted hover:text-accent flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
                        </div>

                        <form method="POST" action="{{ route('communities.media.update', $community) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="quick_comm_avatar" class="block text-xs font-medium text-ink-strong mb-1">Community Avatar</label>
                                <input id="quick_comm_avatar" name="avatar" type="file" data-crop-kind="community-avatar" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold hover:file:bg-accent/10" />
                                <p class="text-[11px] text-ink-muted mt-1">Optimal: 256×256 px (1:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="quick_comm_avatar" class="hidden mt-2 flex items-center gap-2.5 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped avatar preview" class="w-10 h-10 rounded-lg object-cover border border-accent/35">
                                    <span data-crop-meta class="font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($community->avatar)
                                    <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_avatar" value="1" data-crop-remove-for="quick_comm_avatar" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                        <span>Remove current avatar</span>
                                    </label>
                                @endif
                            </div>

                            <div>
                                <label for="quick_comm_banner" class="block text-xs font-medium text-ink-strong mb-1">Community Banner</label>
                                <input id="quick_comm_banner" name="banner" type="file" data-crop-kind="banner" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold hover:file:bg-accent/10" />
                                <p class="text-[11px] text-ink-muted mt-1">Optimal: 1200×300 px (4:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="quick_comm_banner" class="hidden mt-2 space-y-1 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped banner preview" class="w-full h-14 rounded object-cover border border-accent/35">
                                    <span data-crop-meta class="block font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($community->banner)
                                    <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_banner" value="1" data-crop-remove-for="quick_comm_banner" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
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
                            Ban expires {{ $activeBan->expires_at->diffForHumans() }} (<time datetime="{{ $activeBan->expires_at->toIso8601String() }}" data-local-time="{{ $activeBan->expires_at->toIso8601String() }}" data-local-format="day-datetime">{{ $activeBan->expires_at->format('M j, Y H:i') }} UTC</time>).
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

                <x-feed-toolbar :view-mode="$viewMode" :per-page="$perPage" />

                @if ($flairs->isNotEmpty())
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1">
                        <a href="{{ route('communities.show', $community) }}"
                           class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold border transition-colors {{ $activeFlair === null ? 'bg-accent text-accent-ink border-accent' : 'bg-surface-alt text-ink-muted border-hairline/25 nav-hover-gold' }}">
                            All
                        </a>
                        @foreach ($flairs as $flairOption)
                            @php($isFlairActive = $activeFlair?->id === $flairOption->id)
                            <a href="{{ route('communities.show', [$community, 'flair' => $flairOption->id]) }}"
                               class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold border transition-opacity {{ $isFlairActive ? 'ring-2 ring-accent/60' : 'opacity-85 hover:opacity-100' }} {{ \App\Models\CommunityFlair::badgeClasses($flairOption->color) }}">
                                {{ $flairOption->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @forelse ($posts as $post)
                    @php($badge = $badgesByUser[$post->user_id] ?? ['is_admin' => false, 'roles' => collect()])
                    <x-post-card
                        :post="$post"
                        :view-mode="$viewMode"
                        :user-vote="$postVotes[$post->id] ?? 0"
                        :can-vote="$canVote"
                        :show-community="false"
                        :author-badge="$badge"
                        :poll-data="$pollPayloads[$post->id] ?? null" />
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

            @if ($canViewContent)
                <x-community-links-card :links="$links" />
                <x-community-rules-card :community="$community" :rules="$rules" />
                <x-community-staff-card :staff="$staff" />
            @endif
        </aside>
        </div>
    </div>
</x-app-layout>
