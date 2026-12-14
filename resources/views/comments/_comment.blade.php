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
    <div class="text-sm text-ink whitespace-pre-line mt-1 leading-relaxed max-w-[65ch]">{{ $comment->body }}</div>

    <div class="flex flex-wrap items-center gap-3 mt-2 text-xs">
        <x-vote-control
            :action="route('comments.vote', $comment)"
            :score="$comment->score ?? 0"
            :user-vote="($commentVotes ?? [])[$comment->id] ?? 0"
            :can-vote="$canVote ?? false"
            size="sm" />

        @auth
            @if ($canComment ?? false)
                <details>
                    <summary class="cursor-pointer font-medium text-accent hover:underline py-1">Reply</summary>
                    <form method="POST" action="{{ route('comments.store', $post) }}" class="mt-2 space-y-2">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <textarea name="body" rows="2" required placeholder="Write a reply..."
                                  class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm"></textarea>
                        <button type="submit"
                                class="px-3 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                            Reply
                        </button>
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
        ])
    @endforeach
</div>
