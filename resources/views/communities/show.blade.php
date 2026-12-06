<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">t/{{ $community->name }}</h2>
                @if ($community->description)
                    <p class="text-sm text-[#C7D2E0]/85 mt-0.5">{{ $community->description }}</p>
                @endif
            </div>

            @auth
                <div class="flex items-center gap-2">
                    @if ($isMember)
                        <form method="POST" action="{{ route('communities.leave', $community) }}">
                            @csrf @method('DELETE')
                            <button class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Leave
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors cursor-pointer">
                                Join
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('posts.create', $community) }}"
                       class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                        New post
                    </a>
                </div>
            @endauth
        </div>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @forelse ($posts as $post)
            <a href="{{ route('posts.show', $post) }}"
               class="flex items-start justify-between gap-4 panel-elevated p-5 rounded-xl border border-[#D4B06A]/15 hover:border-[#D4B06A]/45 transition">
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-[#FFFFFF] text-lg">{{ $post->title }}</div>
                    <p class="text-xs text-[#C7D2E0]/75 mt-1">by {{ $post->user->name }} · {{ $post->created_at->diffForHumans() }}</p>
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
    </div>
</x-app-layout>
