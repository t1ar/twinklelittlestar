@props([
    'staff' => ['owner' => null, 'admins' => collect(), 'moderators' => collect()],
])

@php
    $owner = $staff['owner'] ?? null;
    $admins = $staff['admins'] ?? collect();
    $moderators = $staff['moderators'] ?? collect();
    $hasAny = $owner !== null || $admins->isNotEmpty() || $moderators->isNotEmpty();
@endphp

@if ($hasAny)
    <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-4">
        <h3 class="font-semibold text-sm text-ink-strong">Community Team</h3>

        @if ($owner)
            <div class="space-y-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Owner</p>
                <a href="{{ route('users.show', $owner) }}"
                   data-hover-user="{{ $owner->username }}"
                   class="flex items-center justify-between gap-2.5 p-1.5 -mx-1.5 rounded-lg nav-hover-gold transition-colors group">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <x-avatar :src="$owner->avatar_url" :name="$owner->name" size="sm" shape="circle" />
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-ink-strong group-hover:text-accent truncate transition-colors">{{ $owner->name }}</p>
                            <p class="font-mono text-[10px] text-ink-muted truncate">{{ 'u/' . ltrim((string) $owner->username, '@') }}</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/40 shrink-0">
                        Owner
                    </span>
                </a>
            </div>
        @endif

        @if ($admins->isNotEmpty())
            <div class="space-y-1.5 pt-2 border-t border-hairline/15">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Admins</p>
                <div class="space-y-1">
                    @foreach ($admins as $adminUser)
                        <a href="{{ route('users.show', $adminUser) }}"
                           data-hover-user="{{ $adminUser->username }}"
                           class="flex items-center justify-between gap-2.5 p-1.5 -mx-1.5 rounded-lg nav-hover-gold transition-colors group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <x-avatar :src="$adminUser->avatar_url" :name="$adminUser->name" size="sm" shape="circle" />
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-strong group-hover:text-accent truncate transition-colors">{{ $adminUser->name }}</p>
                                    <p class="font-mono text-[10px] text-ink-muted truncate">{{ 'u/' . ltrim((string) $adminUser->username, '@') }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-accent/15 text-accent border border-accent/40 shrink-0">
                                Admin
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($moderators->isNotEmpty())
            <div class="space-y-1.5 pt-2 border-t border-hairline/15">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Moderators</p>
                <div class="space-y-1">
                    @foreach ($moderators as $entry)
                        @php($modUser = $entry['user'])
                        <a href="{{ route('users.show', $modUser) }}"
                           data-hover-user="{{ $modUser->username }}"
                           class="flex items-center justify-between gap-2 p-1.5 -mx-1.5 rounded-lg nav-hover-gold transition-colors group">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <x-avatar :src="$modUser->avatar_url" :name="$modUser->name" size="sm" shape="circle" />
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-strong group-hover:text-accent truncate transition-colors">{{ $modUser->name }}</p>
                                    <p class="font-mono text-[10px] text-ink-muted truncate">{{ 'u/' . ltrim((string) $modUser->username, '@') }}</p>
                                </div>
                            </div>
                            <div class="shrink-0">
                                <x-role-badge :roles="$entry['roles']" />
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
