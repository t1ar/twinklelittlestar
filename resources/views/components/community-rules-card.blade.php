@props([
    'community',
    'rules' => collect(),
])

@if ($rules->isNotEmpty())
    <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-semibold text-sm text-ink-strong">t/{{ $community->name }} Rules</h3>
            <span class="font-mono text-[11px] text-ink-muted tabular-nums">{{ $rules->count() }}</span>
        </div>

        <ol class="divide-y divide-hairline/15">
            @foreach ($rules as $index => $rule)
                @php($hasDesc = filled($rule->description))
                <li class="py-2 first:pt-0 last:pb-0" @if ($hasDesc) x-data="{ open: false }" @endif>
                    @if ($hasDesc)
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="w-full flex items-start justify-between gap-2 text-left py-0.5 group cursor-pointer">
                            <span class="flex items-start gap-2 min-w-0">
                                <span class="font-mono text-xs text-ink-muted tabular-nums shrink-0 mt-0.5">{{ $index + 1 }}.</span>
                                <span class="text-xs font-medium text-ink-strong group-hover:text-accent transition-colors leading-snug">{{ $rule->title }}</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-ink-muted group-hover:text-accent shrink-0 mt-0.5 transition-transform duration-150"
                                 :class="open ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open"
                             x-transition.opacity.duration.150ms
                             style="display: none;"
                             class="pl-5 pt-1.5 text-xs text-ink-muted leading-relaxed whitespace-pre-line">
                            {{ $rule->description }}
                        </div>
                    @else
                        <div class="flex items-start gap-2 py-0.5">
                            <span class="font-mono text-xs text-ink-muted tabular-nums shrink-0 mt-0.5">{{ $index + 1 }}.</span>
                            <span class="text-xs font-medium text-ink-strong leading-snug">{{ $rule->title }}</span>
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
@endif
