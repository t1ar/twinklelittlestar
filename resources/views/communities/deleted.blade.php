<x-app-layout active="communities">
    <div class="py-8 sm:py-12 max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="panel-elevated rounded-2xl border border-danger/35 p-6 sm:p-8 space-y-5">
            <div class="flex items-start gap-4">
                <x-avatar :src="$community->avatar_url" :name="$community->name" size="lg" shape="rounded" />
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-bold text-xl sm:text-2xl text-ink-strong tracking-tight">t/{{ $community->name }}</h1>
                        @if ($community->wasDeletedByStaff())
                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-danger/15 text-danger border border-danger/40">
                                Removed by site staff
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/35">
                                Scheduled for deletion
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-ink-muted font-mono tabular-nums">
                        {{ $community->members_count }} members · {{ $community->posts_count }} posts preserved
                    </p>
                </div>
            </div>

            <div class="rounded-xl bg-surface-alt border border-hairline/20 p-4 text-sm text-ink space-y-2">
                <p>
                    This community is currently hidden from public feeds, search, and visitors.
                </p>
                @if ($purgeAt)
                    <p class="text-xs text-ink-muted">
                        Scheduled for permanent deletion on <time datetime="{{ $purgeAt->toIso8601String() }}" data-local-time="{{ $purgeAt->toIso8601String() }}" data-local-format="datetime" class="font-mono text-ink-strong">{{ $purgeAt->format('M j, Y H:i') }} UTC</time>
                        ({{ $daysRemaining }} {{ \Illuminate\Support\Str::plural('day', $daysRemaining) }} remaining).
                    </p>
                @endif
            </div>

            @if ($canRestore)
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <a href="{{ route('communities.index') }}"
                       class="px-4 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-ink nav-hover-gold transition-colors">
                        ← Back to Communities
                    </a>

                    <form method="POST" action="{{ $isCreator && ! $community->wasDeletedByStaff() ? route('communities.restore', $community) : route('dev.communities.restore', $community) }}">
                        @csrf
                        <button type="submit"
                                class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                            Restore Community
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-xl bg-danger/10 border border-danger/35 p-4 text-xs text-danger">
                    This community was removed by site staff and cannot be self-restored.
                </div>
                <div>
                    <a href="{{ route('communities.index') }}"
                       class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-ink nav-hover-gold transition-colors">
                        ← Back to Communities
                    </a>
                </div>
            @endif

            @if ($isDeveloper)
                <div class="pt-3 border-t border-hairline/15 flex items-center justify-between gap-3 text-xs">
                    <span class="text-ink-muted">Developer tools</span>
                    <a href="{{ route('dev.index', ['tab' => 'communities', 'filter' => 'trashed']) }}"
                       class="font-semibold text-accent hover:underline">
                        Manage in Dev Console →
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
