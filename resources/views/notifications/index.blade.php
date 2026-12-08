<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">
                    Notifications
                </h2>
                @if ($unreadCount > 0)
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-[#D4B06A] text-[#764E00]">
                        {{ $unreadCount }} unread
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-2 bg-[#060914] border border-[#D4B06A]/40 text-[#F0D79A] text-xs font-semibold rounded-lg nav-hover-gold transition-colors cursor-pointer">
                        Mark all read
                    </button>
                </form>

                <form method="POST" action="{{ route('notifications.clear-read') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-3.5 py-2 bg-[#060914] border border-red-400/35 text-red-300 text-xs font-semibold rounded-lg hover:bg-red-500/15 transition-colors cursor-pointer">
                        Clear read
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-4">
            @if (session('status'))
                <div class="rounded-xl bg-[#D4B06A]/15 border border-[#D4B06A]/40 px-4 py-3 text-sm text-[#F0D79A]">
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

            <div class="flex flex-wrap items-center gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('notifications.index', ['filter' => $key]) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $filter === $key ? 'bg-[#D4B06A] text-[#764E00]' : 'bg-[#0A0D19] text-[#F0D79A] border border-[#D4B06A]/25 nav-hover-gold' }}">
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
                            'security' => 'bg-rose-500/15 text-rose-300 border-rose-400/40',
                            'mod_queue' => 'bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
                            'social' => 'bg-sky-500/15 text-sky-300 border-sky-400/40',
                            default => 'bg-[#D4B06A]/15 text-[#F0D79A] border-[#D4B06A]/40',
                        };
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <div class="panel-elevated rounded-xl p-4 border transition {{ $isUnread ? 'border-[#D4B06A]/45' : 'border-[#D4B06A]/15 opacity-85' }}">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('notifications.open', $notification->id) }}" class="min-w-0 flex-1 group">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full border {{ $catClass }}">
                                        {{ $catLabel }}
                                    </span>
                                    @if ($isUnread)
                                        <span class="w-2 h-2 rounded-full bg-[#F0D79A] inline-block" title="Unread"></span>
                                    @endif
                                    <span class="text-xs text-[#C7D2E0]/65">
                                        {{ $notification->created_at?->diffForHumans() }}
                                    </span>
                                </div>
                                <h3 class="font-semibold text-[#FFFFFF] group-hover:text-[#F0D79A] transition-colors">
                                    {{ $notification->data['title'] ?? 'Notification' }}
                                </h3>
                                @if (! empty($notification->data['body']))
                                    <p class="text-sm text-[#C7D2E0] mt-1">
                                        {{ $notification->data['body'] }}
                                    </p>
                                @endif
                            </a>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($isUnread)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-xs rounded-lg nav-hover-gold cursor-pointer">
                                            Mark read
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1 bg-[#060914] border border-red-400/30 text-red-300 text-xs rounded-lg hover:bg-red-500/15 cursor-pointer">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="panel-elevated rounded-xl p-8 border border-[#D4B06A]/15 text-center text-[#C7D2E0]">
                        No notifications found for this filter.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $notifications->links() }}
            </div>
        </div>

        <aside id="preferences" class="space-y-4">
            <div class="panel-elevated rounded-xl p-5 border border-[#D4B06A]/20 space-y-4">
                <div>
                    <h3 class="font-semibold text-[#FFFFFF]">Notification Preferences</h3>
                    <p class="text-xs text-[#C7D2E0]/75 mt-0.5">
                        Choose which optional alerts appear in your bell &amp; notifications feed.
                    </p>
                </div>

                <form method="POST" action="{{ route('notifications.preferences.update') }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <label class="flex items-start gap-2.5 text-sm text-[#C7D2E0] cursor-pointer">
                        <input type="checkbox" name="notify_social" value="1"
                               @checked($user->notify_social)
                               class="mt-0.5 rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                        <span>
                            <span class="font-medium text-[#FFFFFF]">Social</span>
                            <span class="block text-xs text-[#C7D2E0]/70">Comments on your posts and replies to your comments.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 text-sm text-[#C7D2E0] cursor-pointer">
                        <input type="checkbox" name="notify_community" value="1"
                               @checked($user->notify_community)
                               class="mt-0.5 rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                        <span>
                            <span class="font-medium text-[#FFFFFF]">Community updates</span>
                            <span class="block text-xs text-[#C7D2E0]/70">Post approvals/rejections, mod removals, join requests, and role updates.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 text-sm text-[#C7D2E0] cursor-pointer">
                        <input type="checkbox" name="notify_mod_queue" value="1"
                               @checked($user->notify_mod_queue)
                               class="mt-0.5 rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                        <span>
                            <span class="font-medium text-[#FFFFFF]">Moderation queue</span>
                            <span class="block text-xs text-[#C7D2E0]/70">New pending posts and private join requests for communities you moderate.</span>
                        </span>
                    </label>

                    <div class="p-3 rounded-lg bg-[#060914] border border-[#D4B06A]/20 text-xs text-[#C7D2E0]/85">
                        <span class="font-semibold text-[#F0D79A]">Always On:</span>
                        Account Security alerts (password/email changes, new device logins — in-app &amp; email) and Community Kick/Ban notices cannot be muted.
                    </div>

                    <button type="submit"
                            class="w-full px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                        Save Preferences
                    </button>
                </form>
            </div>
        </aside>
    </div>
</x-app-layout>
