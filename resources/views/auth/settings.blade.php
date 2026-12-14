<x-app-layout active="settings">
    <div class="py-6 sm:py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         x-data="{
            mode: window.twinkleTheme ? window.twinkleTheme.getMode() : 'system',
            feedView: @js(auth()->user()->feed_view ?? 'compact'),
            allowDms: @js((bool) (auth()->user()->allow_dms ?? true)),
            tncOpen: false,
            setMode(next) {
                this.mode = next;
                window.twinkleTheme?.setMode(next);
            },
            setAllowDms(next) {
                this.allowDms = Boolean(next);
                const token = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.getAttribute('content') || '';
                fetch(@js(route('preferences.ui.update')), {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ allow_dms: Boolean(next) }),
                }).catch(() => {});
            },
            setFeedView(next) {
                this.feedView = next;
                const token = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.getAttribute('content') || '';
                fetch(@js(route('preferences.ui.update')), {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ feed_view: next }),
                }).catch(() => {});
            }
         }"
         @keydown.escape.window="tncOpen = false"
         @twinkle:theme-changed.window="mode = $event.detail.mode">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-ink-strong tracking-tight">Settings</h1>
                <p class="text-xs text-ink-muted mt-0.5">Customize your display theme and jump to account controls.</p>
            </div>
            <a href="{{ route('home') }}"
               class="px-3.5 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-accent nav-hover-gold transition-colors">
                ← Back Home
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6">
            <div class="space-y-6">
                <!-- Display Mode -->
                <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-ink-strong">Display Mode</h2>
                        <p class="text-xs text-ink-muted mt-0.5">Follow your device setting, or choose Midnight Sky (dark) or Daylight Paper (light).</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <button type="button" @click="setMode('system')"
                            :aria-pressed="mode === 'system'"
                            :class="{ 'border-accent bg-accent/10': mode === 'system', 'border-hairline/20 bg-surface-alt': mode !== 'system' }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Follow Device</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Browser / OS setting</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="12" rx="2"/>
                                <path stroke-linecap="round" d="M8 20h8M12 16v4"/>
                            </svg>
                        </button>

                        <button type="button" @click="setMode('dark')"
                            :aria-pressed="mode === 'dark'"
                            :class="{ 'border-accent bg-accent/10': mode === 'dark', 'border-hairline/20 bg-surface-alt': mode !== 'dark' }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Dark Mode</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Midnight Sky · Stars</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                            </svg>
                        </button>

                        <button type="button" @click="setMode('light')"
                            :aria-pressed="mode === 'light'"
                            :class="{ 'border-accent bg-accent/10': mode === 'light', 'border-hairline/20 bg-surface-alt': mode !== 'light' }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Light Mode</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Daylight Paper</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="4"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                            </svg>
                        </button>
                    </div>
                </section>

                <!-- Post Style -->
                <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-ink-strong">Post Layout</h2>
                        <p class="text-xs text-ink-muted mt-0.5">Choose your default feed style across Home, communities, and profiles.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="setFeedView('compact')"
                            :aria-pressed="feedView === 'compact'"
                            :class="{ 'border-accent bg-accent/10': feedView === 'compact', 'border-hairline/20 bg-surface-alt': feedView !== 'compact' }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Compact</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Dense rows with small thumbnails</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                            </svg>
                        </button>

                        <button type="button" @click="setFeedView('card')"
                            :aria-pressed="feedView === 'card'"
                            :class="{ 'border-accent bg-accent/10': feedView === 'card', 'border-hairline/20 bg-surface-alt': feedView !== 'card' }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Card</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Expanded previews and inline media</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="4" y="5" width="16" height="14" rx="2"/>
                                <path stroke-linecap="round" d="M4 11h16"/>
                            </svg>
                        </button>
                    </div>
                </section>

                <!-- Messaging & Privacy -->
                <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-5">
                    <div>
                        <h2 class="text-base font-semibold text-ink-strong">Messaging &amp; Privacy</h2>
                        <p class="text-xs text-ink-muted mt-0.5">Control who can send you direct messages and manage blocked accounts.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="setAllowDms(true)"
                            :aria-pressed="allowDms === true"
                            :class="{ 'border-accent bg-accent/10': allowDms === true, 'border-hairline/20 bg-surface-alt': allowDms !== true }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Everyone</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Any user (except blocked) can DM you</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                            </svg>
                        </button>

                        <button type="button" @click="setAllowDms(false)"
                            :aria-pressed="allowDms === false"
                            :class="{ 'border-accent bg-accent/10': allowDms === false, 'border-hairline/20 bg-surface-alt': allowDms !== false }"
                            class="text-left border rounded-xl p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between gap-2">
                            <div>
                                <span class="block text-sm font-semibold text-ink-strong">Nobody</span>
                                <span class="block text-xs text-ink-muted mt-0.5">Disable incoming direct messages</span>
                            </div>
                            <svg class="w-5 h-5 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2"/>
                                <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/>
                            </svg>
                        </button>
                    </div>

                    <div class="pt-4 border-t border-hairline/15 space-y-3">
                        <h3 class="text-sm font-semibold text-ink-strong">Blocked Users</h3>
                        @if (($blockedUsers ?? collect())->isEmpty())
                            <p class="text-xs text-ink-muted">You haven&apos;t blocked anyone.</p>
                        @else
                            <div class="space-y-2">
                                @foreach ($blockedUsers as $blockedUser)
                                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-surface-alt border border-hairline/20">
                                        <a href="{{ route('users.show', $blockedUser) }}" class="flex items-center gap-2.5 min-w-0">
                                            <x-avatar :src="$blockedUser->avatar_url" :name="$blockedUser->name" size="sm" shape="circle" />
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold text-ink-strong truncate">{{ $blockedUser->name }}</p>
                                                <p class="font-mono text-[11px] text-ink-muted truncate">{{ 'u/' . ltrim((string) $blockedUser->username, '@') }}</p>
                                            </div>
                                        </a>
                                        <form method="POST" action="{{ route('users.unblock', $blockedUser) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg bg-surface border border-hairline/25 text-xs font-semibold text-accent nav-hover-gold cursor-pointer">
                                                Unblock
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Account & Preferences Links -->
                <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-3">
                    <h2 class="text-base font-semibold text-ink-strong">Account &amp; Notifications</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <a href="{{ route('profile.edit') }}"
                           class="p-4 rounded-xl bg-surface-alt border border-hairline/20 hover:border-accent/45 transition-colors">
                            <p class="font-semibold text-sm text-ink-strong">Profile &amp; Password</p>
                            <p class="text-xs text-ink-muted mt-1">Edit your name, email, password, or delete your account.</p>
                        </a>
                        <a href="{{ route('notifications.index') }}#preferences"
                           class="p-4 rounded-xl bg-surface-alt border border-hairline/20 hover:border-accent/45 transition-colors">
                            <p class="font-semibold text-sm text-ink-strong">Notification Preferences</p>
                            <p class="text-xs text-ink-muted mt-1">Mute or enable Social, Community, and Mod Queue alerts.</p>
                        </a>
                    </div>
                </section>
            </div>

            <aside class="lg:sticky lg:top-20 self-start space-y-4">
                <div class="panel-elevated rounded-xl border border-hairline/20 p-5 space-y-3">
                    <h3 class="font-semibold text-ink-strong">About Twinkle</h3>
                    <p class="text-xs text-ink leading-relaxed">
                        A nocturnal, stargazing-inspired community forum for sharing posts, nested discussions, and curated spaces.
                    </p>
                    <button type="button"
                            @click="tncOpen = true"
                            class="inline-block text-xs font-medium text-accent hover:underline cursor-pointer">
                        View Terms &amp; Conditions
                    </button>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="panel-elevated rounded-xl border border-hairline/20 p-5">
                    @csrf
                    <button type="submit"
                            class="w-full py-2 rounded-lg bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold cursor-pointer">
                        Log Out
                    </button>
                </form>
            </aside>
        </div>

        <!-- Terms and Conditions Popup Modal -->
        <div x-show="tncOpen"
             x-transition.opacity.duration.150ms
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="settingsTncModalTitle"
             @click.self="tncOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-canvas/85 px-4 py-5">
            <div class="w-full max-w-2xl max-h-[84vh] flex flex-col bg-surface border border-hairline/35 rounded-xl shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between px-6 py-3.5 border-b border-hairline/25">
                    <h3 id="settingsTncModalTitle" class="text-base md:text-lg font-bold text-ink-strong">
                        Terms &amp; Conditions
                    </h3>
                    <button type="button"
                            @click="tncOpen = false"
                            aria-label="Close Terms and Conditions"
                            class="text-ink-muted hover:text-accent text-xl leading-none px-2 cursor-pointer">
                        &times;
                    </button>
                </div>
                <div class="px-6 py-4 overflow-y-auto space-y-4 text-xs sm:text-sm text-ink leading-relaxed">
                    <x-tnc-content />
                </div>
                <div class="px-6 py-3.5 border-t border-hairline/25 flex items-center justify-end">
                    <button type="button"
                            @click="tncOpen = false"
                            class="px-5 py-1.5 rounded-md text-xs font-bold bg-accent hover:bg-accent-soft text-accent-ink btn-glow cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
