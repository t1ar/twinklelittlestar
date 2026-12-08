@php($commentBadge = ($badgesByUser[$comment->user_id] ?? ['is_admin' => false, 'roles' => collect()]))

<div class="mt-4 pl-4 border-l-2 border-[#D4B06A]/35">
    <p class="text-xs text-[#F0D79A]/85 flex flex-wrap items-center gap-1.5">
        <span>{{ $comment->user->name }}</span>
        <x-role-badge :is-admin="$commentBadge['is_admin']" :roles="$commentBadge['roles']" />
        <span>· {{ $comment->created_at->diffForHumans() }}</span>
    </p>
    <div class="text-[#C7D2E0] whitespace-pre-line mt-0.5">{{ $comment->body }}</div>

    @auth
        <div class="flex gap-4 mt-1.5 text-xs">
            @if ($canComment ?? false)
                <details>
                    <summary class="cursor-pointer text-[#F0D79A] hover:underline">Reply</summary>
                    <form method="POST" action="{{ route('comments.store', $post) }}" class="mt-2 space-y-2">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <textarea name="body" rows="2" required
                                  class="w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm text-sm"></textarea>
                        <button type="submit"
                                class="px-3 py-1.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold rounded-lg btn-glow transition-all cursor-pointer">
                            Reply
                        </button>
                    </form>
                </details>
            @endif

            @if (auth()->id() === $comment->user_id || ($canDeleteComments ?? false))
                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                      onsubmit="return confirm('Delete this comment?')">
                    @csrf @method('DELETE')
                    <button class="text-red-400 hover:underline cursor-pointer">Delete</button>
                </form>
            @endif
        </div>
    @endauth

    {{-- the recursion: render this comment's replies with this same file --}}
    @foreach ($byParent->get($comment->id, []) as $reply)
        @include('comments._comment', [
            'comment' => $reply,
            'badgesByUser' => $badgesByUser ?? [],
            'canDeleteComments' => $canDeleteComments ?? false,
            'canComment' => $canComment ?? false,
        ])
    @endforeach
</div>
