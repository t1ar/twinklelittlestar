@props([
    'links' => collect(),
    'title' => 'Community Links',
])

@if ($links->isNotEmpty())
    <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-3">
        <h3 class="font-semibold text-sm text-ink-strong">{{ $title }}</h3>

        <div class="space-y-2">
            @foreach ($links as $link)
                @php
                    $isPrimary = ($link->style ?? 'outline') === 'primary';
                    $btnClass = $isPrimary
                        ? 'bg-accent hover:bg-accent-soft text-accent-ink font-bold btn-glow'
                        : 'bg-surface-alt border border-hairline/25 text-accent font-semibold nav-hover-gold';
                @endphp
                <a href="{{ $link->url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-lg text-xs transition-colors {{ $btnClass }}">
                    <span class="truncate">{{ $link->label }}</span>
                    <svg class="w-3.5 h-3.5 shrink-0 opacity-80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14L21 3m0 0h-6m6 0v6M14 10l-4 4m-3 7H5a2 2 0 01-2-2V7a2 2 0 012-2h6"/>
                    </svg>
                </a>
            @endforeach
        </div>
    </div>
@endif
