@php
    $cleanUsername = ltrim((string) ($user->username ?? $user->name), '@');
    $initials = strtoupper(substr(trim($user->name), 0, 1) ?: 'T');
    $avatarUrl = !empty($user->avatar) ? asset('storage/' . $user->avatar) : null;
    $userPosts = $user->posts()->with('community')->latest()->get();
@endphp

<x-app-layout active="profile">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6">
        <div class="space-y-6 min-w-0">
            <div>
                <h1 class="text-2xl font-bold text-ink-strong tracking-tight">Profile</h1>
                <p class="text-xs text-ink-muted mt-0.5">Manage your account details, password, and posts.</p>
            </div>

            <!-- Profile Information -->
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-ink-strong">Profile Information</h2>
                    <p class="text-xs text-ink-muted mt-0.5">Update your display name and email address.</p>
                </div>

                @if (session('status') === 'profile-updated')
                    <div class="rounded-lg bg-accent/15 border border-accent/40 px-4 py-2.5 text-xs text-accent">
                        Profile updated.
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="name" class="block text-xs font-medium text-ink-strong mb-1.5">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-medium text-ink-strong mb-1.5">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                            Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <!-- Update Password -->
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-ink-strong">Update Password</h2>
                    <p class="text-xs text-ink-muted mt-0.5">Use a strong, unique password to keep your account secure.</p>
                </div>

                @if (session('status') === 'password-updated')
                    <div class="rounded-lg bg-accent/15 border border-accent/40 px-4 py-2.5 text-xs text-accent">
                        Password updated.
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="update_password_current_password" class="block text-xs font-medium text-ink-strong mb-1.5">Current Password</label>
                        <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="update_password_password" class="block text-xs font-medium text-ink-strong mb-1.5">New Password</label>
                            <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                                   class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
                        </div>
                        <div>
                            <label for="update_password_password_confirmation" class="block text-xs font-medium text-ink-strong mb-1.5">Confirm Password</label>
                            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                   class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-5 py-2 bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                            Update Password
                        </button>
                    </div>
                </form>
            </section>

            <!-- Your Posts -->
            <section class="panel-elevated rounded-xl border border-hairline/20 p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-ink-strong">Your Posts</h2>
                    <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $userPosts->count() }} total</span>
                </div>

                @forelse ($userPosts as $post)
                    <div class="p-4 rounded-xl bg-surface-alt border border-hairline/20 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            @if ($post->community)
                                <a href="{{ route('communities.show', $post->community) }}" class="text-[11px] font-medium text-accent hover:underline">
                                    t/{{ $post->community->name }}
                                </a>
                            @endif
                            <a href="{{ route('posts.show', $post) }}" class="block font-semibold text-sm text-ink-strong hover:text-accent transition-colors mt-0.5">
                                {{ $post->title }}
                            </a>
                            <p class="font-mono text-[11px] text-ink-muted mt-1 tabular-nums">
                                {{ $post->created_at?->diffForHumans() }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-danger hover:underline cursor-pointer shrink-0">
                                Delete
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">You haven't created any posts yet.</p>
                @endforelse
            </section>

            <!-- Delete Account -->
            <section class="panel-elevated rounded-xl border border-danger/35 p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-danger">Delete Account</h2>
                    <p class="text-xs text-ink-muted mt-0.5">
                        Once your account is deleted, all of your posts, comments, and data will be permanently removed.
                    </p>
                </div>

                <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-3">
                    @csrf
                    @method('DELETE')

                    <div>
                        <label for="delete_account_password" class="block text-xs font-medium text-ink-strong mb-1.5">Password</label>
                        <input id="delete_account_password" name="password" type="password" placeholder="Enter your password to confirm"
                               class="w-full bg-surface-alt border border-danger/35 focus:border-danger text-ink-strong placeholder-ink-muted text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-5 py-2 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold rounded-lg cursor-pointer">
                            Delete Account
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <!-- Sticky Right Identity Rail -->
        <aside class="lg:sticky lg:top-20 self-start space-y-4">
            <div class="panel-elevated rounded-xl border border-hairline/20 p-5 space-y-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-full overflow-hidden bg-accent/15 border border-accent/40 flex items-center justify-center text-accent font-bold text-lg shrink-0">
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <span>{{ $initials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-ink-strong truncate">{{ $user->name }}</p>
                        <p class="font-mono text-xs text-ink-muted truncate">{{ '@' . $cleanUsername }}</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-hairline/15 space-y-2 text-xs text-ink-muted">
                    <div class="flex items-center justify-between">
                        <span>Posts</span>
                        <span class="font-mono font-semibold text-ink-strong tabular-nums">{{ $userPosts->count() }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Member since</span>
                        <span class="font-mono text-ink-strong">{{ $user->created_at?->format('M Y') }}</span>
                    </div>
                </div>

                <div class="pt-2 space-y-2">
                    <a href="{{ route('notifications.index') }}#preferences"
                       class="block w-full text-center px-4 py-2 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors">
                        Notification Preferences
                    </a>
                    <a href="{{ route('settings') }}"
                       class="block w-full text-center px-4 py-2 rounded-lg bg-surface-alt border border-hairline/20 text-ink text-xs font-medium nav-hover-gold transition-colors">
                        Display Settings
                    </a>
                </div>
            </div>
        </aside>
    </div>
</x-app-layout>
