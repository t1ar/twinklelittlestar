@props([
    'flair' => null,
    'community' => null,
    'clickable' => true,
    'size' => 'sm',
])

@if ($flair)
    @php
        $badgeClass = \App\Models\CommunityFlair::badgeClasses((string) $flair->color);
        $sizeClass = $size === 'md'
            ? 'px-2.5 py-1 text-xs'
            : 'px-2 py-0.5 text-[11px]';
    @endphp

    @if ($clickable && $community)
        <a href="{{ route('communities.show', [$community, 'flair' => $flair->id]) }}"
           class="inline-flex items-center gap-1 font-semibold rounded-full border transition-opacity hover:opacity-85 {{ $sizeClass }} {{ $badgeClass }}">
            <span>{{ $flair->name }}</span>
        </a>
    @else
        <span class="inline-flex items-center gap-1 font-semibold rounded-full border {{ $sizeClass }} {{ $badgeClass }}">
            <span>{{ $flair->name }}</span>
        </span>
    @endif
@endif
