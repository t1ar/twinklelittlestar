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
        @if (session('status'))
            <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                {{ session('status') }}
            </div>
        @endif

        @if (isset($trashedCommunities) && $trashedCommunities->isNotEmpty())
            <section class="panel-elevated rounded-xl border border-danger/35 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-ink-strong">Recently Deleted Communities</h2>
                        <p class="text-xs text-ink-muted mt-0.5">
                            Communities scheduled for deletion remain hidden and can be restored within {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days unless removed by site staff.
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach ($trashedCommunities as $trashed)
                        <div class="p-3.5 rounded-xl bg-surface-alt border border-hairline/20 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-avatar :src="$trashed->avatar_url" :name="$trashed->name" size="md" shape="rounded" />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('communities.show', $trashed) }}"
                                           class="font-semibold text-sm text-ink-strong hover:text-accent transition-colors">
                                            t/{{ $trashed->name }}
                                        </a>
                                        @if ($trashed->wasDeletedByStaff())
                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-danger/15 text-danger border border-danger/40">
                                                Removed by site staff
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/35">
                                                {{ $trashed->daysUntilPurge() }} {{ \Illuminate\Support\Str::plural('day', $trashed->daysUntilPurge()) }} left
                                            </span>
                                        @endif
                                    </div>
                                    <p class="font-mono text-[11px] text-ink-muted mt-0.5 tabular-nums">
                                        @php $purgeAt = $trashed->scheduledPurgeAt(); @endphp
                                        {{ $trashed->members_count }} members · {{ $trashed->posts_count }} posts @if ($purgeAt)· Purges <time datetime="{{ $purgeAt->toIso8601String() }}" data-local-time="{{ $purgeAt->toIso8601String() }}" data-local-format="date">{{ $purgeAt->format('M j, Y') }}</time>@endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($trashed->canBeRestoredBy(auth()->user()))
                                    <form method="POST" action="{{ route('communities.restore', $trashed) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs font-medium text-danger">Cannot be self-restored</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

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
