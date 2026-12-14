@props([
    'tierList',
    'post',
    'preview' => false,
    'showActions' => false,
    'remixUrl' => null,
])

@php
    $tiers = $tierList->tiers;
    $itemsByTier = $tierList->items->groupBy('tier_list_tier_id');
    $unrankedItems = $itemsByTier->get('', collect())->merge($itemsByTier->get(null, collect()));

    $displayTiers = $preview
        ? $tiers->filter(fn ($t) => ($itemsByTier->get($t->id)?->count() ?? 0) > 0)->take(4)
        : $tiers;

    if ($preview && $displayTiers->isEmpty()) {
        $displayTiers = $tiers->take(4);
    }

    $remixedFrom = $tierList->remixedFromPost;
    $canViewRemixSource = $remixedFrom !== null
        && $remixedFrom->isApproved()
        && $remixedFrom->community !== null
        && $remixedFrom->community->canViewContent(auth()->user());

    $exportPayload = $showActions ? [
        'title' => $tierList->title ?: $post->title,
        'postTitle' => $post->title,
        'communityName' => $post->community->name ?? 'community',
        'slug' => \Illuminate\Support\Str::slug($tierList->title ?: $post->title) ?: 'tierlist',
        'tiers' => $tiers->map(function ($t) use ($itemsByTier) {
            $colors = \App\Models\TierListTier::canvasColors($t->color);
            return [
                'label' => $t->label,
                'bg' => $colors['bg'],
                'fg' => $colors['fg'],
                'items' => ($itemsByTier->get($t->id) ?? collect())->map(fn ($it) => [
                    'label' => $it->label,
                    'imageUrl' => $it->image_url,
                ])->values()->all(),
            ];
        })->values()->all(),
    ] : null;
@endphp

<div class="rounded-xl border border-hairline/25 bg-surface-alt/60 {{ $preview ? 'p-3' : 'p-4 sm:p-5' }} space-y-3"
     @if ($showActions)
         x-data="tierListExport({ data: @js($exportPayload) })"
     @endif>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-accent/15 text-accent border border-accent/30 text-[11px] font-semibold uppercase tracking-wider">
                    Tier List
                </span>
                @if ($tierList->title)
                    <h4 class="font-semibold text-ink-strong {{ $preview ? 'text-sm' : 'text-base' }} truncate">
                        {{ $tierList->title }}
                    </h4>
                @endif
            </div>

            @if ($tierList->remixed_from_post_id !== null)
                <p class="text-xs text-ink-muted">
                    Remixed from
                    @if ($canViewRemixSource)
                        <a href="{{ route('posts.show', $remixedFrom) }}" class="text-accent hover:underline font-medium">
                            {{ \Illuminate\Support\Str::limit($remixedFrom->title, 60) }}
                        </a>
                    @else
                        <span class="italic">an unavailable post</span>
                    @endif
                </p>
            @endif
        </div>

        @if ($showActions)
            <div class="flex flex-wrap items-center gap-2">
                @if ($remixUrl)
                    <a href="{{ $remixUrl }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Make your own</span>
                    </a>
                @endif
                <button type="button"
                        @click="downloadPng()"
                        :disabled="exporting"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface border border-hairline/30 hover:border-accent/50 text-ink-strong text-xs font-semibold cursor-pointer disabled:opacity-50">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                    </svg>
                    <span x-text="exporting ? 'Exporting...' : 'Download PNG'"></span>
                </button>
            </div>
        @endif
    </div>

    <div class="rounded-lg overflow-hidden border border-hairline/25 divide-y divide-hairline/20 bg-canvas/60">
        @foreach ($displayTiers as $tier)
            @php
                $rowItems = $itemsByTier->get($tier->id) ?? collect();
                $visibleItems = $preview ? $rowItems->take(8) : $rowItems;
                $overflowCount = $preview ? max(0, $rowItems->count() - 8) : 0;
            @endphp
            <div class="flex items-stretch {{ $preview ? 'min-h-[52px]' : 'min-h-[80px]' }}">
                <div class="{{ $preview ? 'w-14 text-xs' : 'w-20 sm:w-24 text-sm' }} shrink-0 flex items-center justify-center px-2 py-2 font-bold text-center break-words border-r border-hairline/20 {{ \App\Models\TierListTier::badgeClasses($tier->color) }}">
                    {{ $tier->label }}
                </div>
                <div class="flex-1 p-1.5 sm:p-2 flex flex-wrap items-center gap-1.5 sm:gap-2 min-w-0">
                    @forelse ($visibleItems as $item)
                        @if ($item->image_url)
                            <div class="relative {{ $preview ? 'w-12 h-12' : 'w-[72px] h-[72px] sm:w-20 sm:h-20' }} rounded-md overflow-hidden border border-hairline/25 bg-surface shrink-0"
                                 title="{{ $item->label ?? '' }}">
                                <img src="{{ $item->image_url }}"
                                     alt="{{ $item->label ?: 'Tier item' }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover" />
                                @if ($item->label && ! $preview)
                                    <span class="absolute inset-x-0 bottom-0 px-1 py-0.5 bg-canvas/85 text-[10px] font-semibold text-ink-strong text-center truncate">
                                        {{ $item->label }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="{{ $preview ? 'h-12 max-w-[110px] px-2 text-[11px]' : 'min-h-[72px] max-w-[130px] px-2.5 py-1.5 text-xs' }} rounded-md border border-hairline/30 bg-surface flex items-center justify-center text-center font-semibold text-ink-strong break-words">
                                {{ $item->label }}
                            </div>
                        @endif
                    @empty
                        <span class="text-xs text-ink-muted italic px-2">—</span>
                    @endforelse

                    @if ($overflowCount > 0)
                        <span class="px-2 py-1 rounded-md bg-surface border border-hairline/25 text-[11px] font-mono text-ink-muted">
                            +{{ $overflowCount }}
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($preview)
        <div class="flex items-center justify-between text-xs text-ink-muted">
            <span class="font-mono tabular-nums">{{ $tiers->count() }} tiers · {{ $tierList->items->count() }} items</span>
            <a href="{{ route('posts.show', $post) }}" class="font-semibold text-accent hover:underline">
                View full tier list →
            </a>
        </div>
    @elseif ($unrankedItems->isNotEmpty())
        <div class="pt-1 space-y-1.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                Unranked ({{ $unrankedItems->count() }})
            </p>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($unrankedItems as $uItem)
                    @if ($uItem->image_url)
                        <div class="relative w-14 h-14 rounded-md overflow-hidden border border-hairline/25 bg-surface shrink-0"
                             title="{{ $uItem->label ?? '' }}">
                            <img src="{{ $uItem->image_url }}"
                                 alt="{{ $uItem->label ?: 'Unranked item' }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover opacity-85" />
                        </div>
                    @else
                        <div class="px-2.5 py-1.5 rounded-md border border-hairline/25 bg-surface text-xs font-medium text-ink-muted">
                            {{ $uItem->label }}
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</div>
