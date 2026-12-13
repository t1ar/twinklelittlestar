<x-app-layout active="notifications">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6">
        <div class="space-y-4 min-w-0">
            <!-- Inline Notifications Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h1 class="font-bold text-2xl text-ink-strong tracking-tight">
                        Notifications
                    </h1>
                    @if ($unreadCount > 0)
                        <span class="px-2.5 py-0.5 font-mono text-xs font-bold rounded-full bg-accent text-accent-ink tabular-nums">
                            {{ $unreadCount }} unread
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit"
                                class="px-3.5 py-2 bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold transition-colors cursor-pointer">
                            Mark all read
                        </button>
                    </form>

                    <form method="POST" action="{{ route('notifications.clear-read') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3.5 py-2 bg-surface-alt border border-danger/35 text-danger text-xs font-semibold rounded-lg hover:bg-danger/10 transition-colors cursor-pointer">
                            Clear read
                        </button>
                    </form>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @php
                $tabs = [
                    'all' => 'All',
                    'unread' => 'Unread',
                    'social' => 'Social',
                    'community' => 'Community',
                    'mod_queue' => 'Mod Queue',
                    'security' => 'Security',
                ];
            @endphp

            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('notifications.index', ['filter' => $key]) }}"
                       class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $filter === $key ? 'bg-accent text-accent-ink' : 'bg-surface text-ink border border-hairline/20 nav-hover-gold' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="space-y-3">
                @forelse ($notifications as $notification)
                    @php
                        $cat = (string) ($notification->data['category'] ?? 'community');
                        $catLabel = match ($cat) {
                            'security' => 'Security',
                            'mod_queue' => 'Mod Queue',
                            'social' => 'Social',
                            default => 'Community',
                        };
                        $catClass = match ($cat) {
                            'security' => 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40',
                            'mod_queue' => 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                            'social' => 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40',
                            default => 'bg-accent/15 text-accent border-accent/40',
                        };
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <div class="panel-elevated rounded-xl p-4 border transition-colors {{ $isUnread ? 'border-accent/45' : 'border-hairline/15 opacity-85' }}">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('notifications.open', $notification->id) }}" class="min-w-0 flex-1 group">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full border {{ $catClass }}">
                                        {{ $catLabel }}
                                    </span>
                                    @if ($isUnread)
                                        <span class="w-2 h-2 rounded-full bg-accent inline-block" title="Unread"></span>
                                    @endif
                                    <span class="font-mono text-xs text-ink-muted tabular-nums">
                                        {{ $notification->created_at?->diffForHumans() }}
                                    </span>
                                </div>
                                <h3 class="font-semibold text-ink-strong group-hover:text-accent transition-colors">
                                    {{ $notification->data['title'] ?? 'Notification' }}
                                </h3>
                                @if (! empty($notification->data['body']))
                                    <p class="text-sm text-ink mt-1 max-w-[65ch]">
                                        {{ $notification->data['body'] }}
                                    </p>
                                @endif
                            </a>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($isUnread)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1.5 bg-surface-alt border border-hairline/25 text-accent text-xs font-medium rounded-lg nav-hover-gold cursor-pointer">
                                            Mark read
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-surface-alt border border-danger/30 text-danger text-xs font-medium rounded-lg hover:bg-danger/10 cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="panel-elevated rounded-xl p-10 border border-hairline/20 text-center text-sm text-ink-muted">
                        No notifications found for this filter.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $notifications->links() }}
            </div>
        </div>

        <aside id="preferences" class="lg:sticky lg:top-20 self-start space-y-4">
            <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-4">
                <div>
                    <h3 class="font-semibold text-ink-strong">Notification Preferences</h3>
                    <p class="text-xs text-ink-muted mt-0.5">
                        Choose which optional alerts appear in your bell &amp; notifications feed.
                    </p>
                </div>

                <form method="POST" action="{{ route('notifications.preferences.update') }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="notify_social" value="1"
                               @checked($user->notify_social)
                               class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                        <span>
                            <span class="font-medium text-ink-strong">Social</span>
                            <span class="block text-xs text-ink-muted">Comments on your posts and replies to your comments.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="notify_community" value="1"
                               @checked($user->notify_community)
                               class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                        <span>
                            <span class="font-medium text-ink-strong">Community updates</span>
                            <span class="block text-xs text-ink-muted">Post approvals/rejections, mod removals, join requests, and role updates.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                        <input type="checkbox" name="notify_mod_queue" value="1"
                               @checked($user->notify_mod_queue)
                               class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                        <span>
                            <span class="font-medium text-ink-strong">Moderation queue</span>
                            <span class="block text-xs text-ink-muted">New pending posts and private join requests for communities you moderate.</span>
                        </span>
                    </label>

                    <div class="p-3 rounded-lg bg-surface-alt border border-hairline/20 text-xs text-ink">
                        <span class="font-semibold text-accent">Always On:</span>
                        Account Security alerts (password/email changes, new device logins — in-app &amp; email) and Community Kick/Ban notices cannot be muted.
                    </div>

                    <button type="submit"
                            class="w-full px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                        Save Preferences
                    </button>
                </form>
            </div>
        </aside>
    </div>
</x-app-layout>
