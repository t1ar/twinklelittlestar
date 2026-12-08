<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">t/{{ $community->name }}</h2>
                    @if ($community->isPrivate())
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                            Private
                        </span>
                    @endif
                    @if ($community->require_post_approval)
                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide rounded-full bg-[#D4B06A]/15 text-[#F0D79A] border border-[#D4B06A]/40">
                            Approve-first
                        </span>
                    @endif
                </div>
                @if ($community->description)
                    <p class="text-sm text-[#C7D2E0]/85 mt-0.5">{{ $community->description }}</p>
                @endif
            </div>

            @auth
                <div class="flex flex-wrap items-center gap-2">
                    @if ($canManage)
                        <a href="{{ route('communities.manage', $community) }}"
                           class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/45 text-[#F0D79A] text-sm font-semibold rounded-lg nav-hover-gold transition-colors">
                            Manage
                        </a>
                    @endif

                    @if ($isCreator)
                        <span class="px-3 py-2 text-xs font-bold rounded-lg bg-[#D4B06A]/15 text-[#F0D79A] border border-[#D4B06A]/35">
                            Creator
                        </span>
                    @elseif ($isMember)
                        <form method="POST" action="{{ route('communities.leave', $community) }}">
                            @csrf @method('DELETE')
                            <button class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Leave
                            </button>
                        </form>
                    @elseif (! $isBanned && $community->isPublic())
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Join
                            </button>
                        </form>
                    @endif

                    @if ($canCreatePost)
                        <a href="{{ route('posts.create', $community) }}"
                           class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                            New post
                        </a>
                    @endif
                </div>
            @endauth
        </div>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="rounded-xl bg-[#D4B06A]/15 border border-[#D4B06A]/40 px-4 py-3 text-sm text-[#F0D79A]">
                {{ session('status') }}
            </div>
        @endif

        @if ($isBanned)
            <div class="rounded-xl bg-red-950/60 border border-red-500/40 px-5 py-4 text-sm text-red-200 space-y-1">
                <p class="font-semibold text-red-100">You are banned from this community.</p>
                @if ($activeBan->reason)
                    <p>Reason: {{ $activeBan->reason }}</p>
                @endif
                <p class="text-xs text-red-200/80">
                    @if ($activeBan->expires_at)
                        Ban expires {{ $activeBan->expires_at->diffForHumans() }} ({{ $activeBan->expires_at->toDayDateTimeString() }}).
                    @else
                        This ban is permanent.
                    @endif
                </p>
            </div>
        @endif

        @if (! $canViewContent)
            <div class="panel-elevated p-8 rounded-xl border border-[#D4B06A]/20 text-center space-y-4">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">This is a private community</h3>
                <p class="text-sm text-[#C7D2E0]">
                    Only approved members can view posts, submit posts, or comment here.
                </p>

                @auth
                    @if (! $isBanned)
                        @if ($joinRequest && $joinRequest->status === 'pending')
                            <span class="inline-block px-4 py-2 rounded-lg bg-[#D4B06A]/15 border border-[#D4B06A]/35 text-sm font-medium text-[#F0D79A]">
                                Join request pending approval
                            </span>
                        @else
                            @if ($joinRequest && $joinRequest->status === 'rejected')
                                <p class="text-xs text-red-300">Your previous join request was declined.</p>
                            @endif
                            <form method="POST" action="{{ route('communities.join', $community) }}">
                                @csrf
                                <button type="submit"
                                        class="px-5 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                                    Request to join
                                </button>
                            </form>
                        @endif
                    @endif
                @else
                    <a href="{{ route('login') }}"
                       class="inline-block px-5 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                        Log in to request access
                    </a>
                @endauth
            </div>
        @else
            @if ($myUnapprovedPosts->isNotEmpty())
                <div class="panel-elevated p-4 rounded-xl border border-[#D4B06A]/25 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#F0D79A]">
                        Your pending &amp; rejected posts
                    </h3>
                    @foreach ($myUnapprovedPosts as $myPost)
                        <a href="{{ route('posts.show', $myPost) }}"
                           class="flex items-center justify-between gap-3 p-2.5 rounded-lg bg-[#060914] hover:bg-[#060914]/70">
                            <span class="text-sm font-medium text-[#FFFFFF] truncate">{{ $myPost->title }}</span>
                            @if ($myPost->isPending())
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/40">
                                    Pending
                                </span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40">
                                    Rejected
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            @forelse ($posts as $post)
                @php($badge = $badgesByUser[$post->user_id] ?? ['is_admin' => false, 'roles' => collect()])
                <a href="{{ route('posts.show', $post) }}"
                   class="flex items-start justify-between gap-4 panel-elevated p-5 rounded-xl border border-[#D4B06A]/15 hover:border-[#D4B06A]/45 transition">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-[#FFFFFF] text-lg">{{ $post->title }}</div>
                        <p class="text-xs text-[#C7D2E0]/75 mt-1 flex flex-wrap items-center gap-1.5">
                            <span>by {{ $post->user->name }}</span>
                            <x-role-badge :is-admin="$badge['is_admin']" :roles="$badge['roles']" />
                            <span>· {{ $post->created_at->diffForHumans() }}</span>
                        </p>
                    </div>
                    @if ($post->images->isNotEmpty())
                        @php($firstImage = $post->images->first())
                        <div class="relative shrink-0 w-24 h-20 overflow-hidden rounded-lg bg-[#060914] border border-[#D4B06A]/20">
                            <img src="{{ $firstImage->thumb_url }}"
                                 alt="{{ $post->title }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover" />
                            @if ($post->images->count() > 1)
                                <span class="absolute bottom-1 right-1 px-1.5 py-0.5 text-xs font-bold rounded bg-[#060914]/90 text-[#F0D79A] border border-[#D4B06A]/35">
                                    +{{ $post->images->count() - 1 }}
                                </span>
                            @endif
                        </div>
                    @endif
                </a>
            @empty
                <div class="panel-elevated p-8 rounded-xl border border-[#D4B06A]/15 text-center text-[#C7D2E0]">
                    No posts yet.
                </div>
            @endforelse

            {{ $posts->links() }}
        @endif
    </div>
</x-app-layout>
