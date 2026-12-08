<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('communities.show', $post->community) }}"
           class="text-sm font-medium text-[#F0D79A] hover:underline">
            t/{{ $post->community->name }}
        </a>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="rounded-xl bg-[#D4B06A]/15 border border-[#D4B06A]/40 px-4 py-3 text-sm text-[#F0D79A]">
                {{ session('status') }}
            </div>
        @endif

        @if ($post->isPending())
            <div class="rounded-xl bg-amber-950/50 border border-amber-400/40 px-5 py-4 text-sm text-amber-200 space-y-3">
                <div>
                    <p class="font-semibold text-amber-100">Pending moderator approval</p>
                    <p class="text-xs text-amber-200/80">This post is only visible to the author and moderators until approved.</p>
                </div>

                @if ($canApprovePosts)
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('communities.posts.approve', [$post->community, $post]) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3.5 py-1.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold rounded-lg cursor-pointer">
                                Approve
                            </button>
                        </form>
                        <form method="POST" action="{{ route('communities.posts.reject', [$post->community, $post]) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="rejection_reason" placeholder="Optional rejection reason"
                                   class="bg-[#060914] border border-red-400/40 text-[#FFFFFF] text-xs rounded-lg px-2.5 py-1.5" />
                            <button type="submit"
                                    class="px-3.5 py-1.5 bg-red-900/70 hover:bg-red-800 text-red-100 text-xs font-semibold rounded-lg cursor-pointer">
                                Reject
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @elseif ($post->isRejected())
            <div class="rounded-xl bg-red-950/60 border border-red-500/40 px-5 py-4 text-sm text-red-200 space-y-1">
                <p class="font-semibold text-red-100">This post was rejected by moderators.</p>
                @if ($post->rejection_reason)
                    <p>Reason: {{ $post->rejection_reason }}</p>
                @endif
            </div>
        @endif

        @php($postBadge = $badgesByUser[$post->user_id] ?? ['is_admin' => false, 'roles' => collect()])

        <article class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/15">
            <h1 class="text-2xl font-bold text-[#FFFFFF]">{{ $post->title }}</h1>
            <p class="text-xs text-[#C7D2E0]/75 mt-1.5 flex flex-wrap items-center gap-1.5">
                <span>by {{ $post->user->name }}</span>
                <x-role-badge :is-admin="$postBadge['is_admin']" :roles="$postBadge['roles']" />
                <span>· {{ $post->created_at->diffForHumans() }}</span>
            </p>

            @if ($post->url)
                <a href="{{ $post->url }}" target="_blank" rel="noopener noreferrer"
                   class="block mt-4 text-[#F0D79A] hover:underline break-all">
                    {{ $post->url }}
                </a>
            @endif

            @if ($post->body)
                <div class="mt-4 text-[#C7D2E0] whitespace-pre-line leading-relaxed">{{ $post->body }}</div>
            @endif

            @if ($post->images->isNotEmpty())
                @if ($post->images->count() === 1)
                    @php($image = $post->images->first())
                    <div class="mt-4">
                        <a href="{{ $image->url }}" target="_blank" rel="noopener noreferrer" class="block">
                            <img src="{{ $image->url }}"
                                 alt="{{ $post->title }}"
                                 width="{{ $image->width }}"
                                 height="{{ $image->height }}"
                                 loading="lazy"
                                 class="w-full h-auto rounded-lg object-contain bg-[#060914] border border-[#D4B06A]/20" />
                        </a>
                    </div>
                @else
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($post->images as $image)
                            <a href="{{ $image->url }}" target="_blank" rel="noopener noreferrer"
                               class="block overflow-hidden rounded-lg bg-[#060914] border border-[#D4B06A]/20">
                                <img src="{{ $image->url }}"
                                     alt="{{ $post->title }}"
                                     width="{{ $image->width }}"
                                     height="{{ $image->height }}"
                                     loading="lazy"
                                     class="w-full h-64 object-cover" />
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif

            @if ($canDeletePost)
                <form method="POST" action="{{ route('posts.destroy', $post) }}"
                      class="mt-6" onsubmit="return confirm('Delete this post?')">
                    @csrf @method('DELETE')
                    <button class="text-sm text-red-400 hover:underline cursor-pointer">Delete</button>
                </form>
            @endif
        </article>

        <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/15">
            <h2 class="font-semibold text-lg text-[#FFFFFF] mb-3">
                {{ $byParent->flatten()->count() }} comments
            </h2>

            @if ($canComment)
                <form method="POST" action="{{ route('comments.store', $post) }}" class="space-y-2.5">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Write a comment..."
                              class="w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] placeholder-[#C7D2E0]/55 rounded-lg shadow-sm">{{ old('body') }}</textarea>
                    <x-input-error :messages="$errors->get('body')" />
                    <button type="submit"
                            class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                        Comment
                    </button>
                </form>
            @elseif (! $post->isApproved())
                <p class="text-sm text-[#C7D2E0]/75">Comments are disabled until this post is approved.</p>
            @elseif (auth()->check())
                <p class="text-sm text-red-300">You cannot comment in this community.</p>
            @else
                <p class="text-sm text-[#C7D2E0]/80">
                    <a href="{{ route('login') }}" class="text-[#F0D79A] underline">Log in</a> to comment.
                </p>
            @endif

            @foreach ($byParent->get(null, []) as $comment)
                @include('comments._comment', [
                    'comment' => $comment,
                    'badgesByUser' => $badgesByUser,
                    'canDeleteComments' => $canDeleteComments,
                    'canComment' => $canComment,
                ])
            @endforeach
        </section>
    </div>
</x-app-layout>
