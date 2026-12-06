<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">
                {{ __('Home') }}
            </h2>

            <div class="flex items-center gap-2">
                <a href="{{ route('communities.index') }}"
                   class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors">
                    Communities
                </a>

                @auth
                    <a href="{{ route('communities.create') }}"
                       class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                        Create community
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-4 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors">
                        Log in
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                        Register
                    </a>
                @endauth
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            @forelse ($posts as $post)
                <article class="panel-elevated rounded-xl p-5 border border-[#D4B06A]/15 hover:border-[#D4B06A]/40 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs text-[#C7D2E0]/75 mb-1.5 flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('communities.show', $post->community) }}"
                                   class="px-2.5 py-0.5 rounded-full bg-[#060914] text-[#F0D79A] font-medium nav-hover-gold">
                                    t/{{ $post->community->name }}
                                </a>
                                <span>·</span>
                                <span>by {{ $post->user->name }}</span>
                                <span>·</span>
                                <span>{{ $post->created_at->diffForHumans() }}</span>
                            </div>

                            <a href="{{ route('posts.show', $post) }}" class="block group">
                                <h3 class="font-semibold text-[#FFFFFF] text-lg group-hover:text-[#F0D79A] transition-colors">
                                    {{ $post->title }}
                                </h3>
                                @if ($post->body)
                                    <p class="mt-1.5 text-sm text-[#C7D2E0] leading-relaxed">
                                        {{ \Illuminate\Support\Str::limit($post->body, 180) }}
                                    </p>
                                @endif
                            </a>
                        </div>

                        @if ($post->images->isNotEmpty())
                            @php($firstImage = $post->images->first())
                            <a href="{{ route('posts.show', $post) }}"
                               class="relative shrink-0 w-24 h-20 overflow-hidden rounded-lg bg-[#060914] border border-[#D4B06A]/20">
                                <img src="{{ $firstImage->thumb_url }}"
                                     alt="{{ $post->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover" />
                                @if ($post->images->count() > 1)
                                    <span class="absolute bottom-1 right-1 px-1.5 py-0.5 text-xs font-bold rounded bg-[#060914]/90 text-[#F0D79A] border border-[#D4B06A]/35">
                                        +{{ $post->images->count() - 1 }}
                                    </span>
                                @endif
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="panel-elevated rounded-xl p-8 border border-[#D4B06A]/15 text-center text-[#C7D2E0]">
                    No posts yet. Join or create a community to start posting!
                </div>
            @endforelse

            <div>
                {{ $posts->links() }}
            </div>
        </div>

        <aside class="space-y-4">
            <div class="panel-elevated rounded-xl p-5 border border-[#D4B06A]/15 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-[#FFFFFF]">Popular Communities</h3>
                    <a href="{{ route('communities.index') }}" class="text-xs text-[#F0D79A] hover:underline">
                        All communities
                    </a>
                </div>

                @forelse ($popularCommunities as $community)
                    <a href="{{ route('communities.show', $community) }}"
                       class="block p-2.5 -mx-2.5 rounded-lg nav-hover-gold transition-colors">
                        <div class="font-medium text-sm text-[#FFFFFF]">t/{{ $community->name }}</div>
                        <div class="text-xs text-[#C7D2E0]/75">
                            {{ $community->members_count }} members · {{ $community->posts_count }} posts
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-[#C7D2E0]/75">No communities yet.</p>
                @endforelse

                <div class="pt-3 border-t border-[#D4B06A]/15 flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('communities.create') }}"
                           class="w-full text-center px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                            Create community
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="flex-1 text-center px-3 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-sm font-medium rounded-lg nav-hover-gold transition-colors">
                            Log in
                        </a>
                        <a href="{{ route('register') }}"
                           class="flex-1 text-center px-3 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                            Register
                        </a>
                    @endauth
                </div>
            </div>
        </aside>
    </div>
</x-app-layout>
