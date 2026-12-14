@props([
    'pollData',
    'canVote' => false,
    'compact' => false,
    'showCloseButton' => false,
])

@php
    $isAuthenticated = auth()->check();
    $loginUrl = route('login');
@endphp

<div x-data="pollCard({
        initial: @js($pollData),
        canVote: @js((bool) $canVote),
        isAuthenticated: @js($isAuthenticated),
        loginUrl: @js($loginUrl),
     })"
     class="rounded-xl border border-hairline/25 bg-surface-alt/70 {{ $compact ? 'p-3.5' : 'p-4 sm:p-5' }} space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="space-y-0.5 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-accent/15 text-accent border border-accent/30">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Poll</span>
                </span>
                <span x-text="poll.allow_multiple ? 'Multiple choice' : 'Single choice'"></span>
            </div>

            <template x-if="poll.question">
                <h4 class="font-semibold text-ink-strong {{ $compact ? 'text-sm' : 'text-base' }} pt-1 leading-snug" x-text="poll.question"></h4>
            </template>
        </div>

        <div class="flex items-center gap-2 text-[11px] shrink-0">
            <span x-show="poll.is_closed"
                  class="px-2 py-0.5 rounded-full bg-surface border border-hairline/30 text-ink-muted font-semibold">
                Closed
            </span>
            <span x-show="!poll.is_closed && poll.closes_at_human"
                  class="px-2 py-0.5 rounded-full bg-accent/10 border border-accent/25 text-accent font-medium"
                  x-text="'Ends ' + poll.closes_at_human"></span>
            <span x-show="!poll.is_closed && !poll.closes_at_human"
                  class="px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-500 font-medium">
                Open
            </span>
        </div>
    </div>

    <div class="space-y-2">
        <template x-for="opt in poll.options" :key="opt.id">
            <div>
                {{-- Voting Mode --}}
                <template x-if="!viewingResults && !poll.is_closed">
                    <button type="button"
                            @click="poll.allow_multiple ? toggleMulti(opt.id) : selectSingle(opt.id)"
                            :disabled="pending || !{{ $canVote ? 'true' : 'false' }}"
                            :class="isOptionSelected(opt.id)
                                ? 'border-accent bg-accent/15 text-ink-strong ring-1 ring-accent/50'
                                : 'border-hairline/25 bg-canvas/60 text-ink hover:border-accent/50'"
                            class="w-full flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg border text-left text-sm transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 flex items-center justify-center border"
                                  :class="[
                                    poll.allow_multiple ? 'rounded' : 'rounded-full',
                                    isOptionSelected(opt.id) ? 'border-accent bg-accent text-accent-ink' : 'border-hairline/40'
                                  ]">
                                <svg x-show="isOptionSelected(opt.id)" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <span class="font-medium break-words" x-text="opt.label"></span>
                        </span>
                    </button>
                </template>

                {{-- Results Mode --}}
                <template x-if="viewingResults || poll.is_closed">
                    <div class="relative overflow-hidden rounded-lg border px-3.5 py-2.5"
                         :class="isUserVote(opt.id) ? 'border-accent/60 bg-canvas/80' : 'border-hairline/20 bg-canvas/50'">
                        <div class="absolute inset-y-0 left-0 transition-all duration-300"
                             :class="isUserVote(opt.id) ? 'bg-accent/25' : 'bg-ink-muted/10'"
                             :style="'width: ' + opt.percentage + '%'"></div>
                        <div class="relative flex items-center justify-between gap-3 text-sm">
                            <span class="flex items-center gap-2 min-w-0">
                                <span x-show="isUserVote(opt.id)"
                                      class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-accent text-accent-ink shrink-0"
                                      title="Your vote">
                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                                <span class="font-medium text-ink-strong break-words" x-text="opt.label"></span>
                            </span>
                            <span class="font-mono text-xs tabular-nums shrink-0 text-ink-muted">
                                <span class="font-semibold text-ink-strong" x-text="opt.percentage + '%'"></span>
                                <span x-text="'(' + opt.votes_count + ')'"></span>
                            </span>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <div x-show="!viewingResults && !poll.is_closed && poll.allow_multiple"
         class="flex flex-wrap items-center gap-2 pt-1">
        <button type="button"
                @click="submitMulti()"
                :disabled="pending"
                class="px-3.5 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer disabled:opacity-50">
            <span x-text="poll.has_voted ? 'Update Vote' : 'Submit Vote'"></span>
        </button>
        <button type="button"
                x-show="poll.has_voted"
                @click="clearVote()"
                :disabled="pending"
                class="px-3 py-1.5 rounded-lg border border-hairline/25 text-xs font-medium text-ink-muted hover:text-danger cursor-pointer">
            Clear Vote
        </button>
    </div>

    <p x-show="error" x-text="error" class="text-xs text-danger font-medium"></p>

    <div class="pt-2 border-t border-hairline/15 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="font-mono tabular-nums" x-text="totalVotersLabel"></span>

            @if ($isAuthenticated && $canVote)
                <template x-if="!poll.is_closed && poll.has_voted && viewingResults">
                    <button type="button"
                            @click="enterEditMode()"
                            class="font-semibold text-accent hover:underline cursor-pointer">
                        Change vote
                    </button>
                </template>
                <template x-if="!poll.is_closed && !poll.has_voted">
                    <button type="button"
                            @click="togglePeek()"
                            class="font-semibold text-accent hover:underline cursor-pointer"
                            x-text="viewingResults ? 'Back to vote' : 'View results'"></button>
                </template>
            @elseif (! $isAuthenticated)
                <template x-if="!poll.is_closed">
                    <a href="{{ $loginUrl }}" class="font-semibold text-accent hover:underline">
                        Log in to vote
                    </a>
                </template>
            @endif
        </div>

        @if ($showCloseButton)
            <button type="button"
                    x-show="poll.can_close && !poll.is_closed"
                    @click="closePoll()"
                    :disabled="pending"
                    class="text-xs font-semibold text-danger hover:underline cursor-pointer disabled:opacity-50">
                Close Poll
            </button>
        @endif
    </div>
</div>
