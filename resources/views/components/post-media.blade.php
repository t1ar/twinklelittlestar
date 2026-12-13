@props([
    'images',
    'title' => '',
])

@if ($images->isNotEmpty())
    @php
        $ratios = $images->map(function ($img) {
            return ($img->width > 0 && $img->height > 0)
                ? ($img->width / $img->height)
                : 1.0;
        })->all();

        $minRatio = min($ratios);
        $stageRatio = $minRatio < 1.0 ? 1.0 : min(2.2, $minRatio);
        $stageAspectRatio = number_format($stageRatio, 4, '.', '');

        $lightboxItems = $images->map(fn ($img) => [
            'url' => $img->url,
            'alt' => $title,
        ])->values()->all();
    @endphp

    <div x-data="{
            index: 0,
            total: {{ $images->count() }},
            prev() { this.index = (this.index - 1 + this.total) % this.total; },
            next() { this.index = (this.index + 1) % this.total; }
         }"
         data-lightbox-images="{{ json_encode($lightboxItems) }}"
         style="aspect-ratio: {{ $stageAspectRatio }}; max-height: 640px;"
         class="relative w-full overflow-hidden rounded-xl bg-canvas/75 border border-hairline/20 select-none">
        @foreach ($images as $i => $image)
            <button type="button"
                    x-show="index === {{ $i }}"
                    @if ($i > 0) style="display: none;" @endif
                    data-lightbox-trigger
                    data-lightbox-index="{{ $i }}"
                    aria-label="View image {{ $i + 1 }} of {{ $images->count() }}"
                    class="w-full h-full flex items-center justify-center cursor-zoom-in">
                <img src="{{ $image->url }}"
                     alt="{{ $title }}"
                     @if ($image->width) width="{{ $image->width }}" @endif
                     @if ($image->height) height="{{ $image->height }}" @endif
                     loading="lazy"
                     class="w-full h-full object-contain" />
            </button>
        @endforeach

        @if ($images->count() > 1)
            <span class="pointer-events-none absolute top-3 right-3 px-2.5 py-0.5 rounded-full bg-canvas/80 text-ink-strong border border-hairline/30 font-mono text-[11px] font-semibold tabular-nums">
                <span x-text="(index + 1) + ' / ' + total">1 / {{ $images->count() }}</span>
            </span>

            <button type="button"
                    @click.stop="prev()"
                    aria-label="Previous image"
                    class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-canvas/80 hover:bg-canvas text-ink-strong border border-hairline/30 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>

            <button type="button"
                    @click.stop="next()"
                    aria-label="Next image"
                    class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-canvas/80 hover:bg-canvas text-ink-strong border border-hairline/30 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 bg-canvas/75 px-2.5 py-1.5 rounded-full flex items-center gap-1.5 border border-hairline/20">
                @foreach ($images as $i => $image)
                    <button type="button"
                            @click.stop="index = {{ $i }}"
                            aria-label="Go to image {{ $i + 1 }}"
                            :class="{
                                'bg-accent w-4': index === {{ $i }},
                                'bg-ink-muted/50 hover:bg-ink-strong w-1.5': index !== {{ $i }}
                            }"
                            class="h-1.5 rounded-full transition-all duration-150 cursor-pointer">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
@endif
