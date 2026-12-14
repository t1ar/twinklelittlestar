<x-app-layout>
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Header -->
        <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-bold text-ink-strong tracking-tight">Developer Console</h1>
                        <x-role-badge :is-developer="true" />
                    </div>
                    <p class="text-xs sm:text-sm text-ink-muted">
                        Platform-wide superadmin controls, site-ban management, and sudo audit log.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    <div class="px-3 py-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <div class="font-mono font-bold text-ink-strong tabular-nums">{{ $stats['users'] }}</div>
                        <div class="text-[11px] text-ink-muted">Users</div>
                    </div>
                    <div class="px-3 py-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <div class="font-mono font-bold text-ink-strong tabular-nums">{{ $stats['communities'] }}</div>
                        <div class="text-[11px] text-ink-muted">Communities</div>
                    </div>
                    <div class="px-3 py-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <div class="font-mono font-bold text-danger tabular-nums">{{ $stats['active_bans'] }}</div>
                        <div class="text-[11px] text-ink-muted">Site Bans</div>
                    </div>
                    <div class="px-3 py-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <div class="font-mono font-bold text-cyan-300 badge-role-dev-text tabular-nums">{{ $stats['developers'] }}</div>
                        <div class="text-[11px] text-ink-muted">Developers</div>
                    </div>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-danger/10 border border-danger/40 px-4 py-3 text-xs text-danger space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Tabs & Search -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-hairline/15">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('dev.index', ['tab' => 'users']) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === 'users' ? 'bg-accent text-accent-ink' : 'bg-surface-alt border border-hairline/20 text-ink nav-hover-gold' }}">
                        Users
                    </a>
                    <a href="{{ route('dev.index', ['tab' => 'communities']) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === 'communities' ? 'bg-accent text-accent-ink' : 'bg-surface-alt border border-hairline/20 text-ink nav-hover-gold' }}">
                        Communities
                    </a>
                    <a href="{{ route('dev.index', ['tab' => 'audit']) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === 'audit' ? 'bg-accent text-accent-ink' : 'bg-surface-alt border border-hairline/20 text-ink nav-hover-gold' }}">
                        Audit Log
                    </a>
                    <a href="{{ route('dev.index', ['tab' => 'safety']) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === 'safety' ? 'bg-accent text-accent-ink' : 'bg-surface-alt border border-hairline/20 text-ink nav-hover-gold' }}">
                        Safety Log ({{ $stats['safety_blocks'] }})
                    </a>
                </div>

                <form method="GET" action="{{ route('dev.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    @if (! in_array($activeTab, ['audit', 'safety'], true))
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    <input type="text" name="q" value="{{ $search }}"
                           placeholder="{{ $activeTab === 'users' ? 'Search name, @username, email...' : ($activeTab === 'communities' ? 'Search community...' : ($activeTab === 'safety' ? 'Search category, excerpt...' : 'Search action or target...')) }}"
                           class="w-56 sm:w-64 bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg px-3 py-1.5 text-xs" />
                    <button type="submit"
                            class="px-3.5 py-1.5 bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                        Search
                    </button>
                </form>
            </div>
        </section>

        <!-- Users Tab -->
        @if ($activeTab === 'users')
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-ink-strong">All Users</h2>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @foreach (['all' => 'All', 'banned' => 'Site Banned', 'developers' => 'Developers'] as $key => $label)
                            <a href="{{ route('dev.index', ['tab' => 'users', 'filter' => $key, 'q' => $search]) }}"
                               class="px-2.5 py-1 rounded-full border {{ $filter === $key ? 'bg-accent/15 border-accent/45 text-accent font-semibold' : 'bg-surface-alt border-hairline/20 text-ink-muted hover:text-ink-strong' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse ($users as $listedUser)
                        <div class="p-4 rounded-xl bg-surface-alt border border-hairline/20 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-avatar :src="$listedUser->avatar_url" :name="$listedUser->name" size="md" shape="circle" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('users.show', $listedUser) }}"
                                               class="font-semibold text-sm text-ink-strong hover:text-accent transition-colors truncate">
                                                {{ $listedUser->name }}
                                            </a>
                                            <x-role-badge :is-developer="$listedUser->isDeveloper()" />
                                            @if ($listedUser->isSiteBanned())
                                                <span class="badge-role-rose px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40">
                                                    Site Banned
                                                </span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-xs text-ink-muted truncate">
                                            {{ 'u/' . $listedUser->username }} · {{ $listedUser->email }}
                                        </div>
                                        <div class="font-mono text-[11px] text-ink-muted tabular-nums mt-0.5">
                                            {{ $listedUser->posts_count }} posts · {{ $listedUser->comments_count }} comments · Joined
                                            @if ($listedUser->created_at)
                                                <time datetime="{{ $listedUser->created_at->toIso8601String() }}" data-local-time="{{ $listedUser->created_at->toIso8601String() }}" data-local-format="date">{{ $listedUser->created_at->format('M j, Y') }}</time>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if ($listedUser->isDeveloper())
                                    <span class="font-mono text-[11px] text-ink-muted px-2.5 py-1 rounded-lg bg-surface border border-hairline/20">
                                        Protected · CLI dev:revoke required
                                    </span>
                                @else
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($listedUser->isSiteBanned())
                                            <form method="POST" action="{{ route('dev.users.unban', $listedUser) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-3 py-1.5 bg-surface border border-hairline/30 text-accent text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                                                    Unban
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('dev.users.destroy', $listedUser) }}"
                                              onsubmit="return confirm('Permanently delete this user account and all their posts, comments, and created communities?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold rounded-lg cursor-pointer">
                                                Delete Account
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            @if ($listedUser->isSiteBanned())
                                <div class="text-xs text-rose-300 badge-role-rose px-3 py-2 rounded-lg bg-rose-500/10 border border-rose-400/30">
                                    <span class="font-semibold">Banned</span>
                                    @if ($listedUser->site_ban_expires_at)
                                        until <time datetime="{{ $listedUser->site_ban_expires_at->toIso8601String() }}" data-local-time="{{ $listedUser->site_ban_expires_at->toIso8601String() }}" data-local-format="datetime">{{ $listedUser->site_ban_expires_at->format('M j, Y H:i') }} UTC</time>
                                    @else
                                        permanently
                                    @endif
                                    @if ($listedUser->siteBannedBy)
                                        by {{ 'u/' . $listedUser->siteBannedBy->username }}
                                    @endif
                                    @if ($listedUser->site_ban_reason)
                                        — {{ $listedUser->site_ban_reason }}
                                    @endif
                                </div>
                            @elseif (! $listedUser->isDeveloper())
                                <form method="POST" action="{{ route('dev.users.ban', $listedUser) }}"
                                      onsubmit="return confirm('Site-ban this user? They will be immediately locked out.')"
                                      class="flex flex-wrap items-center gap-2 pt-2 border-t border-hairline/15 text-xs">
                                    @csrf
                                    <select name="duration" class="bg-surface border border-danger/35 text-ink-strong rounded-lg px-2.5 py-1 text-xs">
                                        <option value="1d">Site-ban 1 day</option>
                                        <option value="7d">Site-ban 7 days</option>
                                        <option value="30d">Site-ban 30 days</option>
                                        <option value="permanent">Permanent site-ban</option>
                                    </select>
                                    <input type="text" name="reason" placeholder="Ban reason (optional)"
                                           class="flex-1 min-w-[180px] bg-surface border border-danger/35 text-ink-strong placeholder-ink-muted rounded-lg px-2.5 py-1 text-xs" />
                                    <button type="submit"
                                            class="px-3 py-1 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 font-semibold rounded-lg cursor-pointer">
                                        Site Ban
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted py-4 text-center">No users matched your filter.</p>
                    @endforelse
                </div>

                <div>{{ $users->links() }}</div>
            </section>

        <!-- Communities Tab -->
        @elseif ($activeTab === 'communities')
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-ink-strong">All Communities</h2>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @foreach (['all' => 'All', 'public' => 'Public', 'private' => 'Private', 'trashed' => 'Trashed (' . ($stats['trashed_communities'] ?? 0) . ')'] as $key => $label)
                            <a href="{{ route('dev.index', ['tab' => 'communities', 'filter' => $key, 'q' => $search]) }}"
                               class="px-2.5 py-1 rounded-full border {{ $filter === $key ? 'bg-accent/15 border-accent/45 text-accent font-semibold' : 'bg-surface-alt border-hairline/20 text-ink-muted hover:text-ink-strong' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse ($communities as $community)
                        <div class="p-4 rounded-xl bg-surface-alt border border-hairline/20 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-avatar :src="$community->avatar_url" :name="$community->name" size="md" shape="rounded" />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('communities.show', $community) }}"
                                           class="font-semibold text-sm text-ink-strong hover:text-accent transition-colors">
                                            t/{{ $community->name }}
                                        </a>
                                        @if ($community->trashed())
                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-danger/15 text-danger border border-danger/40">
                                                Trashed
                                            </span>
                                        @endif
                                        @if ($community->isPrivate())
                                            <span class="badge-role-purple px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40">
                                                Private
                                            </span>
                                        @else
                                            <span class="badge-role-emerald px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/40">
                                                Public
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-xs text-ink-muted tabular-nums">
                                        Creator: {{ $community->creator ? 'u/'.$community->creator->username : 'Unknown' }} · {{ $community->members_count }} members · {{ $community->posts_count }} posts
                                        @if ($community->trashed())
                                            · Deleted by {{ $community->deletedBy ? 'u/'.$community->deletedBy->username : 'Unknown' }} · {{ $community->daysUntilPurge() }}d until purge
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <a href="{{ route('communities.show', $community) }}"
                                   class="px-3 py-1.5 rounded-lg bg-surface border border-hairline/25 text-ink nav-hover-gold font-medium">
                                    Open
                                </a>
                                @if ($community->trashed())
                                    <form method="POST" action="{{ route('dev.communities.restore', $community) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-accent/15 hover:bg-accent/25 text-accent border border-accent/40 font-semibold rounded-lg cursor-pointer">
                                            Restore
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('dev.communities.force-destroy', $community) }}"
                                          onsubmit="return confirm('Permanently delete this community and all its posts, comments, roles, and images? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 font-semibold rounded-lg cursor-pointer">
                                            Force Delete
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('communities.manage', $community) }}"
                                       class="px-3 py-1.5 rounded-lg bg-surface border border-hairline/25 text-accent nav-hover-gold font-semibold">
                                        Manage
                                    </a>
                                    <form method="POST" action="{{ route('dev.communities.destroy', $community) }}"
                                          onsubmit="return confirm('Move this community to Trash for {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days? You can restore or force-delete it in the Trashed filter.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 font-semibold rounded-lg cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted py-4 text-center">No communities matched your filter.</p>
                    @endforelse
                </div>

                <div>{{ $communities->links() }}</div>
            </section>

        <!-- Audit Log Tab -->
        @elseif ($activeTab === 'audit')
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-semibold text-ink-strong">Developer Audit Log</h2>

                <div class="space-y-2.5">
                    @forelse ($auditLogs as $entry)
                        <div class="p-3.5 rounded-xl bg-surface-alt border border-hairline/20 flex flex-wrap items-start justify-between gap-2 text-xs">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono px-2 py-0.5 rounded bg-surface border border-hairline/25 text-accent font-semibold">
                                        {{ $entry->action }}
                                    </span>
                                    <span class="text-ink-strong font-medium">
                                        {{ $entry->actor ? 'u/'.$entry->actor->username : 'CLI' }}
                                    </span>
                                    @if ($entry->target_label)
                                        <span class="text-ink-muted">→</span>
                                        <span class="text-ink-strong">{{ $entry->target_label }}</span>
                                    @endif
                                    @if ($entry->community)
                                        <a href="{{ route('communities.show', $entry->community) }}" class="text-accent hover:underline">
                                            in t/{{ $entry->community->name }}
                                        </a>
                                    @endif
                                </div>
                                @if ($entry->details)
                                    <p class="font-mono text-[11px] text-ink-muted break-all">
                                        {{ json_encode($entry->details, JSON_UNESCAPED_SLASHES) }}
                                    </p>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-ink-muted tabular-nums shrink-0"
                                  data-local-title="{{ $entry->created_at?->toIso8601String() }}"
                                  title="{{ $entry->created_at ? $entry->created_at->toDateTimeString().' UTC' : '' }}">
                                {{ $entry->created_at?->diffForHumans() }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted py-4 text-center">No audit log entries yet.</p>
                    @endforelse
                </div>

                <div>{{ $auditLogs->links() }}</div>
            </section>

        <!-- Safety Log Tab -->
        @else
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-ink-strong">Automated Content Moderation Log</h2>
                    @if ($moderationDriver === 'openai')
                        <span class="badge-role-emerald px-2.5 py-1 text-[11px] font-semibold rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/40">
                            OpenAI omni-moderation-latest Active
                        </span>
                    @elseif ($moderationDriver === 'local')
                        <span class="badge-role-amber px-2.5 py-1 text-[11px] font-semibold rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/40">
                            Local Dev Mode (Keyword Blocklist)
                        </span>
                    @else
                        <span class="badge-role-slate px-2.5 py-1 text-[11px] font-semibold rounded-full bg-slate-500/20 text-slate-200 border border-slate-400/40">
                            Moderation Disabled
                        </span>
                    @endif
                </div>

                <div class="space-y-2.5">
                    @forelse ($safetyEvents as $event)
                        <div class="p-3.5 rounded-xl bg-surface-alt border border-hairline/20 flex flex-wrap items-start justify-between gap-2 text-xs">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($event->decision === 'blocked')
                                        <span class="badge-role-rose px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40">
                                            Blocked
                                        </span>
                                    @else
                                        <span class="badge-role-amber px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-amber-500/15 text-amber-300 border border-amber-400/40">
                                            API Bypassed
                                        </span>
                                    @endif

                                    <span class="font-mono px-2 py-0.5 rounded bg-surface border border-hairline/25 text-ink-muted">
                                        {{ $event->driver }} · {{ $event->content_type }}
                                    </span>

                                    @if ($event->user)
                                        <a href="{{ route('users.show', $event->user) }}" class="font-medium text-ink-strong hover:text-accent">
                                            {{ 'u/' . $event->user->username }}
                                        </a>
                                    @endif

                                    @if ($event->community)
                                        <a href="{{ route('communities.show', $event->community) }}" class="text-accent hover:underline">
                                            in t/{{ $event->community->name }}
                                        </a>
                                    @endif

                                    @if ($event->max_score !== null)
                                        <span class="font-mono text-[11px] text-ink-muted tabular-nums">
                                            max {{ number_format($event->max_score, 2) }}
                                        </span>
                                    @endif
                                </div>

                                @if (! empty($event->categories))
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach ($event->categories as $category)
                                            <span class="font-mono text-[10px] px-2 py-0.5 rounded bg-surface border border-hairline/25 text-accent">
                                                {{ $category }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($event->excerpt)
                                    <p class="text-xs text-ink-muted break-words">{{ $event->excerpt }}</p>
                                @endif
                            </div>

                            <span class="font-mono text-[11px] text-ink-muted tabular-nums shrink-0"
                                  data-local-title="{{ $event->created_at?->toIso8601String() }}"
                                  title="{{ $event->created_at ? $event->created_at->toDateTimeString().' UTC' : '' }}">
                                {{ $event->created_at?->diffForHumans() }}
                            </span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted py-4 text-center">No moderation events recorded yet.</p>
                    @endforelse
                </div>

                <div>{{ $safetyEvents->links() }}</div>
            </section>
        @endif
    </div>
</x-app-layout>
