@props([
    'src' => null,
    'name' => 'T',
    'size' => 'md',
    'shape' => 'circle',
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-5 h-5 text-[10px]',
        'sm' => 'w-6 h-6 text-[11px]',
        'lg' => 'w-12 h-12 text-lg',
        'xl' => 'w-20 h-20 sm:w-24 sm:h-24 text-2xl sm:text-3xl',
        default => 'w-9 h-9 text-xs',
    };

    $shapeClasses = match ($shape) {
        'rounded' => $size === 'xl' ? 'rounded-2xl' : ($size === 'lg' ? 'rounded-xl' : 'rounded-md'),
        default => 'rounded-full',
    };

    $initial = strtoupper(substr(trim((string) $name), 0, 1) ?: 'T');
@endphp

<span {{ $attributes->merge(['class' => "{$sizeClasses} {$shapeClasses} overflow-hidden bg-accent/15 border border-accent/35 flex items-center justify-center font-bold text-accent shrink-0"]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" class="w-full h-full object-cover">
    @else
        <span>{{ $initial }}</span>
    @endif
</span>
