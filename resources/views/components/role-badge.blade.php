@props([
    'isAdmin' => false,
    'roles' => [],
])

@if ($isAdmin || count($roles) > 0)
    <span class="inline-flex flex-wrap items-center gap-1 align-middle">
        @if ($isAdmin)
            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-[#D4B06A]/20 text-[#F0D79A] border border-[#D4B06A]/45">
                Admin
            </span>
        @endif

        @foreach ($roles as $role)
            @php
                $badgeClass = match ($role->color ?? 'gold') {
                    'sky' => 'bg-sky-500/15 text-sky-300 border-sky-400/40',
                    'emerald' => 'bg-emerald-500/15 text-emerald-300 border-emerald-400/40',
                    'rose' => 'bg-rose-500/15 text-rose-300 border-rose-400/40',
                    'purple' => 'bg-purple-500/15 text-purple-300 border-purple-400/40',
                    'amber' => 'bg-amber-500/15 text-amber-300 border-amber-400/40',
                    'indigo' => 'bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                    'slate' => 'bg-slate-500/20 text-slate-200 border-slate-400/40',
                    default => 'bg-[#D4B06A]/15 text-[#F0D79A] border-[#D4B06A]/40',
                };
            @endphp
            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full border {{ $badgeClass }}">
                {{ $role->name }}
            </span>
        @endforeach
    </span>
@endif
