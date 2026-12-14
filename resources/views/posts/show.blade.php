<x-app-layout>
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_270px] xl:grid-cols-[1fr_300px] gap-6">
        <div class="space-y-4 min-w-0">
            <div>
                <a href="{{ $backLink['url'] }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-accent hover:underline">
                    <span>←</span>
                    <span>{{ $backLink['label'] }}</span>
                </a>
            </div>

            @if (session('status'))
                <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @if ($post->isPending())
                <div class="rounded-xl bg-amber-500/10 border border-amber-400/40 px-5 py-4 text-sm text-ink space-y-3">
                    <div>
                        <p class="font-semibold text-ink-strong">Pending moderator approval</p>
                        <p class="text-xs text-ink-muted">This post is only visible to the author and moderators until approved.</p>
                    </div>

                    @if ($canApprovePosts)
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('communities.posts.approve', [$post->community, $post]) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                    Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('communities.posts.reject', [$post->community, $post]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="text" name="rejection_reason" placeholder="Optional rejection reason"
                                       class="bg-surface-alt border border-danger/40 text-ink-strong placeholder-ink-muted text-xs rounded-lg px-2.5 py-1.5 focus:outline-none focus:border-danger" />
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold rounded-lg cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @elseif ($post->isRejected())
                <div class="rounded-xl bg-danger/10 border border-danger/40 px-5 py-4 text-sm text-danger space-y-1">
                    <p class="font-semibold">This post was rejected by moderators.</p>
                    @if ($post->rejection_reason)
                        <p class="text-ink">Reason: {{ $post->rejection_reason }}</p>
                    @endif
                </div>
            @endif

            @php($postBadge = $badgesByUser[$post->user_id] ?? ['is_admin' => false, 'roles' => collect()])

            <article class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted mb-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <a href="{{ route('communities.show', $post->community) }}"
                           data-hover-community="{{ $post->community->slug }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-alt border border-hairline/20 text-accent font-medium nav-hover-gold">
                            @if ($post->community->avatar_url)
                                <img src="{{ $post->community->avatar_url }}" alt="" class="w-3.5 h-3.5 rounded-full object-cover shrink-0">
                            @endif
                            <span>t/{{ $post->community->name }}</span>
                        </a>
                        <span>·</span>
                        <a href="{{ route('users.show', $post->user) }}"
                           data-hover-user="{{ $post->user->username }}"
                           class="inline-flex items-center gap-1.5 text-ink font-medium hover:text-accent transition-colors">
                            @if ($post->user->avatar_url)
                                <img src="{{ $post->user->avatar_url }}" alt="" class="w-4 h-4 rounded-full object-cover shrink-0">
                            @endif
                            <span>by {{ $post->user->name }}</span>
                        </a>
                        <x-role-badge
                            :is-developer="$post->user->isDeveloper()"
                            :is-admin="$postBadge['is_admin']"
                            :roles="$postBadge['roles']" />
                        <span>·</span>
                        <span class="font-mono tabular-nums">{{ $post->created_at->diffForHumans() }}</span>
                    </div>

                    @if ($canDeletePost)
                        <form method="POST" action="{{ route('posts.destroy', $post) }}"
                              onsubmit="return confirm('Delete this post?')">
                            @csrf @method('DELETE')
                            <button class="text-xs font-medium text-danger hover:underline cursor-pointer px-2 py-1">Delete</button>
                        </form>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($post->flair)
                        <x-flair-badge :flair="$post->flair" :community="$post->community" size="md" />
                    @endif
                    <h1 class="text-2xl font-bold text-ink-strong tracking-tight">{{ $post->title }}</h1>
                </div>

                @if ($canEditFlair && ($editableFlairs->isNotEmpty() || $post->flair_id !== null))
                    <div x-data="{ editingFlair: false }" class="mt-2">
                        <button type="button"
                                @click="editingFlair = !editingFlair"
                                class="text-[11px] font-semibold text-accent hover:underline cursor-pointer">
                            {{ $post->flair ? 'Change flair' : '+ Add flair' }}
                        </button>

                        <form x-show="editingFlair"
                              x-transition.opacity.duration.150ms
                              style="display: none;"
                              method="POST"
                              action="{{ route('posts.flair.update', $post) }}"
                              class="mt-2 flex flex-wrap items-center gap-2 p-2.5 rounded-lg bg-surface-alt border border-hairline/25">
                            @csrf
                            @method('PATCH')
                            <select name="flair_id"
                                    class="bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-xs py-1.5 px-2.5">
                                <option value="">No flair</option>
                                @foreach ($editableFlairs as $optFlair)
                                    <option value="{{ $optFlair->id }}" @selected($post->flair_id === $optFlair->id)>
                                        {{ $optFlair->name }}{{ $optFlair->is_mod_only ? ' (Mod)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                                Save
                            </button>
                            <button type="button"
                                    @click="editingFlair = false"
                                    class="px-2.5 py-1.5 rounded-lg text-xs text-ink-muted hover:text-ink-strong cursor-pointer">
                                Cancel
                            </button>
                        </form>
                    </div>
                @endif

                @if ($post->url)
                    <a href="{{ $post->url }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 mt-3 px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/20 text-xs text-accent hover:underline break-all">
                        <span>{{ $post->url }}</span>
                    </a>
                @endif

                @if ($post->body)
                    <div class="mt-4 text-ink whitespace-pre-line leading-relaxed max-w-[65ch]">{{ $post->body }}</div>
                @endif

                @if ($post->images->isNotEmpty())
                    <div class="mt-4">
                        <x-post-media :images="$post->images" :title="$post->title" />
                    </div>
                @endif

                <div class="mt-5 pt-3 border-t border-hairline/15 flex items-center gap-3 text-xs text-ink-muted">
                    <x-vote-control
                        :action="route('posts.vote', $post)"
                        :score="$post->score ?? 0"
                        :user-vote="$postVote"
                        :can-vote="$canVote" />
                    <span class="font-mono tabular-nums">{{ $byParent->flatten()->count() }} comments</span>
                </div>
            </article>

            <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20">
                <h2 class="font-semibold text-lg text-ink-strong mb-3">
                    {{ $byParent->flatten()->count() }} comments
                </h2>

                @if ($canComment)
                    <form method="POST" action="{{ route('comments.store', $post) }}" class="space-y-2.5">
                        @csrf
                        <textarea name="body" rows="3" required placeholder="Add a comment to the discussion..."
                                  class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm">{{ old('body') }}</textarea>
                        <x-input-error :messages="$errors->get('body')" />
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                                Comment
                            </button>
                        </div>
                    </form>
                @elseif (! $post->isApproved())
                    <p class="text-sm text-ink-muted">Comments are disabled until this post is approved.</p>
                @elseif (auth()->check())
                    <p class="text-sm text-danger">You cannot comment in this community.</p>
                @else
                    <p class="text-sm text-ink-muted">
                        <a href="{{ route('login') }}" class="text-accent underline">Log in</a> to comment.
                    </p>
                @endif

                @foreach ($byParent->get(null, []) as $comment)
                    @include('comments._comment', [
                        'comment' => $comment,
                        'badgesByUser' => $badgesByUser,
                        'canDeleteComments' => $canDeleteComments,
                        'canComment' => $canComment,
                        'canVote' => $canVote,
                        'commentVotes' => $commentVotes,
                    ])
                @endforeach
            </section>
        </div>

        <aside class="lg:sticky lg:top-20 self-start space-y-4">
            <x-community-info-card
                :community="$post->community"
                :online-count="$onlineCount"
                :is-member="$isMember"
                :is-creator="$isCreator"
                :is-banned="$isBanned"
                :join-request="$joinRequest"
                :show-join-button="true"
                :show-visit-link="true" />

            <x-community-links-card :links="$links" />
            <x-community-rules-card :community="$post->community" :rules="$rules" />
            <x-community-staff-card :staff="$staff" />
        </aside>
    </div>
</x-app-layout>
