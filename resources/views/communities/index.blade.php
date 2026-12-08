<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-3">
            <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">Communities</h2>
            @auth
                <a href="{{ route('communities.create') }}"
                   class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all">
                    Create community
                </a>
            @endauth
        </div>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @forelse ($communities as $community)
            <a href="{{ route('communities.show', $community) }}"
               class="block panel-elevated p-5 rounded-xl border border-[#D4B06A]/15 hover:border-[#D4B06A]/45 transition">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-[#FFFFFF] text-lg">t/{{ $community->name }}</span>
                    @if ($community->isPrivate())
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                            Private
                        </span>
                    @endif
                </div>
                @if ($community->description)
                    <p class="text-sm text-[#C7D2E0] mt-1">{{ $community->description }}</p>
                @endif
                <p class="text-xs text-[#F0D79A]/85 mt-2">
                    {{ $community->members_count }} members · {{ $community->posts_count }} posts
                </p>
            </a>
        @empty
            <div class="panel-elevated p-8 rounded-xl border border-[#D4B06A]/15 text-center text-[#C7D2E0]">
                No communities yet. Be the first to create one!
            </div>
        @endforelse

        {{ $communities->links() }}
    </div>
</x-app-layout>
