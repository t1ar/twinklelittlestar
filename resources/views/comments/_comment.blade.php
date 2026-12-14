@php($commentBadge = ($badgesByUser[$comment->user_id] ?? ['is_admin' => false, 'roles' => collect()]))

<div class="mt-4 pl-4 border-l-2 border-hairline/25">
    <p class="text-xs text-ink-muted flex flex-wrap items-center gap-1.5">
        <a href="{{ route('users.show', $comment->user) }}"
           data-hover-user="{{ $comment->user->username }}"
           class="inline-flex items-center gap-1.5 font-medium text-ink-strong hover:text-accent transition-colors">
            @if ($comment->user->avatar_url)
                <img src="{{ $comment->user->avatar_url }}" alt="" class="w-4 h-4 rounded-full object-cover shrink-0">
            @endif
            <span>{{ $comment->user->name }}</span>
        </a>
        <x-role-badge
            :is-developer="$comment->user->isDeveloper()"
            :is-admin="$commentBadge['is_admin']"
            :roles="$commentBadge['roles']" />
        <span>·</span>
        <span class="font-mono tabular-nums">{{ $comment->created_at->diffForHumans() }}</span>
    </p>
    @if (! empty($comment->body))
        <div class="text-sm text-ink whitespace-pre-line mt-1 leading-relaxed max-w-[65ch]">{{ $comment->body }}</div>
    @endif

    @if ($comment->hasImage())
        <div class="mt-2"
             data-lightbox-images="{{ json_encode([['url' => $comment->image_url, 'alt' => 'Comment image by '.$comment->user->name]]) }}">
            <button type="button"
                    data-lightbox-trigger
                    data-lightbox-index="0"
                    aria-label="View full-size comment image"
                    class="group relative inline-block overflow-hidden rounded-lg border border-hairline/25 bg-surface-alt cursor-zoom-in">
                <img src="{{ $comment->image_thumb_url }}"
                     alt="Comment image by {{ $comment->user->name }}"
                     @if ($comment->image_width) width="{{ $comment->image_width }}" @endif
                     @if ($comment->image_height) height="{{ $comment->image_height }}" @endif
                     loading="lazy"
                     class="max-h-60 max-w-full sm:max-w-sm w-auto h-auto object-contain block" />
            </button>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3 mt-2 text-xs">
        <x-vote-control
            :action="route('comments.vote', $comment)"
            :score="$comment->score ?? 0"
            :user-vote="($commentVotes ?? [])[$comment->id] ?? 0"
            :can-vote="$canVote ?? false"
            size="sm" />

        @auth
            @if ($canComment ?? false)
                @php($replyAllowImages = $allowCommentImages ?? true)
                <details>
                    <summary class="cursor-pointer font-medium text-accent hover:underline py-1">Reply</summary>
                    <form method="POST"
                          action="{{ route('comments.store', $post) }}"
                          enctype="multipart/form-data"
                          x-data="commentImageComposer({ maxBytes: {{ (int) config('images.comment_max_upload_kb', 5120) * 1024 }} })"
                          class="mt-2 space-y-2">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <textarea name="body"
                                  rows="2"
                                  x-model="bodyText"
                                  :required="!hasImage"
                                  @if ($replyAllowImages)
                                      x-on:paste="handlePaste($event)"
                                  @endif
                                  placeholder="{{ $replyAllowImages ? 'Write a reply... (paste image with Ctrl+V)' : 'Write a reply...' }}"
                                  class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm"></textarea>

                        @if ($replyAllowImages)
                            <div x-show="previewUrl" style="display: none;" class="relative inline-block">
                                <img :src="previewUrl"
                                     :alt="fileName || 'Reply image preview'"
                                     class="max-h-40 max-w-full sm:max-w-xs rounded-lg border border-hairline/25 bg-surface-alt object-contain" />
                                <button type="button"
                                        @click="clearImage()"
                                        aria-label="Remove attached image"
                                        class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-canvas/90 hover:bg-danger text-ink-strong hover:text-white border border-hairline/30 text-xs font-bold flex items-center justify-center cursor-pointer">
                                    ✕
                                </button>
                            </div>
                            <p x-show="error" x-text="error" class="text-xs text-danger"></p>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if ($replyAllowImages)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-alt border border-hairline/25 hover:border-accent/50 text-xs font-semibold text-ink-strong cursor-pointer transition-colors">
                                    <svg class="w-3.5 h-3.5 text-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span x-text="hasImage ? 'Change image' : 'Image'"></span>
                                    <input type="file"
                                           name="image"
                                           x-ref="fileInput"
                                           accept="image/jpeg,image/png,image/webp"
                                           @change="pickFile($event)"
                                           class="hidden" />
                                </label>
                            @else
                                <span></span>
                            @endif

                            <button type="submit"
                                    class="px-3 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                Reply
                            </button>
                        </div>
                    </form>
                </details>
            @endif

            @if (auth()->id() === $comment->user_id || (($canDeleteComments ?? false) && ! $comment->user->isDeveloper()))
                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                      onsubmit="return confirm('Delete this comment?')">
                    @csrf @method('DELETE')
                    <button class="text-danger hover:underline cursor-pointer py-1">Delete</button>
                </form>
            @endif
        @endauth
    </div>

    {{-- the recursion: render this comment's replies with this same file --}}
    @foreach ($byParent->get($comment->id, []) as $reply)
        @include('comments._comment', [
            'comment' => $reply,
            'badgesByUser' => $badgesByUser ?? [],
            'canDeleteComments' => $canDeleteComments ?? false,
            'canComment' => $canComment ?? false,
            'canVote' => $canVote ?? false,
            'commentVotes' => $commentVotes ?? [],
            'allowCommentImages' => $allowCommentImages ?? true,
        ])
    @endforeach
</div>
