@props([
    'action',
    'score' => 0,
    'userVote' => 0,
    'canVote' => false,
    'size' => 'md',
])

@php
    $isSmall = $size === 'sm';
    $btnClass = $isSmall
        ? 'min-h-[36px] sm:min-h-[28px] px-2 flex items-center justify-center transition-colors cursor-pointer'
        : 'min-h-[44px] sm:min-h-[32px] px-2.5 flex items-center justify-center transition-colors cursor-pointer';
    $disabledBtnClass = $isSmall
        ? 'min-h-[36px] sm:min-h-[28px] px-2 flex items-center justify-center text-ink-muted/50 cursor-not-allowed'
        : 'min-h-[44px] sm:min-h-[32px] px-2.5 flex items-center justify-center text-ink-muted/50 cursor-not-allowed';
    $iconClass = $isSmall ? 'w-3.5 h-3.5' : 'w-4 h-4';
    $scoreClass = $isSmall
        ? 'font-mono text-xs font-semibold tabular-nums px-1.5 min-w-[1.5rem] text-center'
        : 'font-mono text-xs font-semibold tabular-nums px-2 min-w-[1.75rem] text-center';
@endphp

@guest
    <div class="inline-flex items-center rounded-full bg-surface-alt border border-hairline/20 select-none overflow-hidden">
        <a href="{{ route('login') }}"
           aria-label="Log in to upvote"
           title="Log in to upvote"
           class="{{ $btnClass }} text-ink-muted hover:text-accent hover:bg-accent/10">
            <svg class="{{ $iconClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4l7 8h-4.5v8h-5v-8H5l7-8z"/>
            </svg>
        </a>

        <span class="{{ $scoreClass }} text-ink-strong">{{ (int) $score }}</span>

        <a href="{{ route('login') }}"
           aria-label="Log in to downvote"
           title="Log in to downvote"
           class="{{ $btnClass }} text-ink-muted hover:text-ink-strong hover:bg-hairline/15">
            <svg class="{{ $iconClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 20l-7-8h4.5V4h5v8H19l-7 8z"/>
            </svg>
        </a>
    </div>
@elseif ($canVote)
    <div x-data="voteControl({ url: @js($action), initialScore: {{ (int) $score }}, initialVote: {{ (int) $userVote }} })"
         class="inline-flex items-center rounded-full bg-surface-alt border border-hairline/20 select-none overflow-hidden">
        <form method="POST" action="{{ $action }}" @submit.prevent="cast(1)" class="contents">
            @csrf
            <input type="hidden" name="value" value="1">
            <button type="submit"
                    aria-label="Upvote"
                    :aria-pressed="userVote === 1"
                    :disabled="pending"
                    :class="{ 'text-accent bg-accent/15': userVote === 1, 'text-ink-muted hover:text-accent hover:bg-accent/10': userVote !== 1 }"
                    class="{{ $btnClass }}">
                <svg class="{{ $iconClass }}" :fill="userVote === 1 ? 'currentColor' : 'none'" fill="{{ (int) $userVote === 1 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4l7 8h-4.5v8h-5v-8H5l7-8z"/>
                </svg>
            </button>
        </form>

        <span x-text="score"
              :class="{ 'text-accent': userVote === 1, 'text-ink-muted': userVote === -1, 'text-ink-strong': userVote === 0 }"
              class="{{ $scoreClass }}">
            {{ (int) $score }}
        </span>

        <form method="POST" action="{{ $action }}" @submit.prevent="cast(-1)" class="contents">
            @csrf
            <input type="hidden" name="value" value="-1">
            <button type="submit"
                    aria-label="Downvote"
                    :aria-pressed="userVote === -1"
                    :disabled="pending"
                    :class="{ 'text-ink-muted bg-hairline/20': userVote === -1, 'text-ink-muted hover:text-ink-strong hover:bg-hairline/15': userVote !== -1 }"
                    class="{{ $btnClass }}">
                <svg class="{{ $iconClass }}" :fill="userVote === -1 ? 'currentColor' : 'none'" fill="{{ (int) $userVote === -1 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20l-7-8h4.5V4h5v8H19l-7 8z"/>
                </svg>
            </button>
        </form>
    </div>
@else
    <div title="Voting is disabled"
         class="inline-flex items-center rounded-full bg-surface-alt border border-hairline/20 select-none overflow-hidden opacity-75">
        <span class="{{ $disabledBtnClass }}" aria-hidden="true">
            <svg class="{{ $iconClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4l7 8h-4.5v8h-5v-8H5l7-8z"/>
            </svg>
        </span>

        <span class="{{ $scoreClass }} text-ink-muted">{{ (int) $score }}</span>

        <span class="{{ $disabledBtnClass }}" aria-hidden="true">
            <svg class="{{ $iconClass }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 20l-7-8h4.5V4h5v8H19l-7 8z"/>
            </svg>
        </span>
    </div>
@endguest
