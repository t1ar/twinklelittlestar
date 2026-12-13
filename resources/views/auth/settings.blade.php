<x-app-layout active="settings">
    <div class="py-6 sm:py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         x-data="{
            mode: window.twinkleTheme ? window.twinkleTheme.getMode() : 'system',
            setMode(next) {
                this.mode = next;
                window.twinkleTheme?.setMode(next);
            }
         }"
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
                    <a href="{{ route('tnc') }}" class="inline-block text-xs font-medium text-accent hover:underline">
                        View Terms &amp; Conditions
                    </a>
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
    </div>
</x-app-layout>
