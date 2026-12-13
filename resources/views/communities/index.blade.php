<x-app-layout active="communities">
    <div class="py-6 sm:py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3 pb-2">
            <div>
                <h1 class="font-bold text-2xl text-ink-strong tracking-tight">Communities</h1>
                <p class="text-xs text-ink-muted mt-0.5">Browse spaces and join conversations</p>
            </div>
            @auth
                <a href="{{ route('communities.create') }}"
                   class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow">
                    Create community
                </a>
            @endauth
        </div>
        @forelse ($communities as $community)
            <a href="{{ route('communities.show', $community) }}"
               data-hover-community="{{ $community->slug }}"
               class="block panel-elevated p-5 rounded-xl border border-hairline/20 hover:border-accent/45 transition-colors group">
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-avatar :src="$community->avatar_url" :name="$community->name" size="md" shape="rounded" />
                    <span class="font-semibold text-ink-strong text-lg group-hover:text-accent transition-colors">t/{{ $community->name }}</span>
                    @if ($community->isPrivate())
                        <span class="badge-role-purple px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                            Private
                        </span>
                    @else
                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/35">
                            Public
                        </span>
                    @endif
                </div>
                @if ($community->description)
                    <p class="text-sm text-ink mt-1.5 max-w-[65ch]">{{ $community->description }}</p>
                @endif
                <p class="font-mono text-xs text-ink-muted mt-2.5 tabular-nums">
                    {{ $community->members_count }} members · {{ $community->posts_count }} posts
                </p>
            </a>
        @empty
            <div class="panel-elevated p-10 rounded-xl border border-hairline/20 text-center text-sm text-ink-muted">
                No communities yet. Be the first to create one!
            </div>
        @endforelse

        <div>
            {{ $communities->links() }}
        </div>
    </div>
</x-app-layout>
