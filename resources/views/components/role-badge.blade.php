@props([
    'isDeveloper' => false,
    'isAdmin' => false,
    'roles' => [],
])

@if ($isDeveloper || $isAdmin || count($roles) > 0)
    <span class="inline-flex flex-wrap items-center gap-1 align-middle">
        @if ($isDeveloper)
            <span title="Developer"
                  class="badge-role-dev inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/50">
                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7l5 5-5 5M12 17h6"/>
                </svg>
                <span>DEV</span>
            </span>
        @endif

        @if ($isAdmin)
            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/40">
                Admin
            </span>
        @endif

        @foreach ($roles as $role)
            @php
                $badgeClass = match ($role->color ?? 'gold') {
                    'sky' => 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40',
                    'emerald' => 'badge-role-emerald bg-emerald-500/15 text-emerald-300 border-emerald-400/40',
                    'rose' => 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40',
                    'purple' => 'badge-role-purple bg-purple-500/15 text-purple-300 border-purple-400/40',
                    'amber' => 'badge-role-amber bg-amber-500/15 text-amber-300 border-amber-400/40',
                    'indigo' => 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                    'slate' => 'badge-role-slate bg-slate-500/20 text-slate-200 border-slate-400/40',
                    default => 'bg-accent/15 text-accent border-accent/40',
                };
            @endphp
            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full border {{ $badgeClass }}">
                {{ $role->name }}
            </span>
        @endforeach
    </span>
@endif
