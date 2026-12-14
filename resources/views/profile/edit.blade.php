@php
    $cleanUsername = preg_replace('/^(?:u\/|@)+/i', '', (string) ($user->username ?? $user->name)) ?? (string) ($user->username ?? $user->name);
    $avatarUrl = $user->avatar_url;
    $bannerUrl = $user->banner_url;
    $userPosts = $user->posts()->whereHas('community')->with('community')->latest()->get();
    $hasPassword = $user->hasPassword();
    $canChangeUsername = $user->canChangeUsername();
    $nextUsernameChangeAt = $user->nextUsernameChangeAt();
    $usernameCooldownDays = $user->usernameCooldownDaysRemaining();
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

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="name" class="block text-xs font-medium text-ink-strong mb-1.5">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="username" class="block text-xs font-medium text-ink-strong mb-1.5">User Tag (u/handle)</label>
                        <div class="flex items-stretch rounded-lg border border-hairline/25 bg-surface-alt focus-within:border-accent focus-within:ring-1 focus-within:ring-accent overflow-hidden {{ $canChangeUsername ? '' : 'opacity-65' }}">
                            <span class="px-3 py-2 bg-surface text-accent font-mono text-sm font-semibold border-r border-hairline/20 select-none flex items-center">u/</span>
                            <input id="username"
                                   name="username"
                                   type="text"
                                   value="{{ old('username', $cleanUsername) }}"
                                   minlength="3"
                                   maxlength="30"
                                   autocomplete="username"
                                   @if (! $canChangeUsername) disabled @endif
                                   class="flex-1 min-w-0 bg-transparent border-0 text-ink-strong font-mono text-sm px-3 py-2 focus:ring-0 focus:outline-none disabled:cursor-not-allowed" />
                        </div>
                        @if ($canChangeUsername)
                            <p class="text-[11px] text-ink-muted mt-1">
                                3–30 characters · letters, numbers, underscores, and hyphens · can be changed once every {{ \App\Models\User::USERNAME_COOLDOWN_DAYS }} days.
                            </p>
                        @else
                            <p class="text-[11px] text-amber-400 mt-1">
                                You can change your u/tag again on
                                @if ($nextUsernameChangeAt)
                                    <time datetime="{{ $nextUsernameChangeAt->toIso8601String() }}" data-local-time="{{ $nextUsernameChangeAt->toIso8601String() }}" data-local-format="date">{{ $nextUsernameChangeAt->format('M j, Y') }}</time>
                                @endif
                                ({{ $usernameCooldownDays }} {{ \Illuminate\Support\Str::plural('day', $usernameCooldownDays) }} left).
                            </p>
                        @endif
                        <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-medium text-ink-strong mb-1.5">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="bio" class="block text-xs font-medium text-ink-strong mb-1.5">Bio</label>
                        <textarea id="bio" name="bio" rows="3" maxlength="300" placeholder="Tell others a bit about yourself..."
                                  class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted text-sm px-3 py-2 rounded-lg focus:outline-none">{{ old('bio', $user->bio) }}</textarea>
                        <x-input-error :messages="$errors->get('bio')" class="mt-1.5" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-hairline/15">
                        <div class="space-y-2">
                            <label for="avatar" class="block text-xs font-medium text-ink-strong">Profile Picture</label>
                            <div class="flex items-center gap-3">
                                <x-avatar :src="$avatarUrl" :name="$user->name" size="lg" shape="circle" />
                                <input id="avatar" name="avatar" type="file" data-crop-kind="user-avatar" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                            </div>
                            <p class="text-[11px] text-ink-muted">Optimal: 256×256 px (1:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                            <div data-crop-preview-for="avatar" class="hidden flex items-center gap-2.5 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                <img src="" alt="Cropped avatar preview" class="w-10 h-10 rounded-full object-cover border border-accent/35">
                                <span data-crop-meta class="font-mono text-[11px] text-accent"></span>
                            </div>
                            @if ($user->avatar)
                                <label class="inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                    <input type="checkbox" name="remove_avatar" value="1" data-crop-remove-for="avatar" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                    <span>Remove profile picture</span>
                                </label>
                            @endif
                            <x-input-error :messages="$errors->get('avatar')" class="mt-1" />
                        </div>

                        <div class="space-y-2">
                            <label for="banner" class="block text-xs font-medium text-ink-strong">Profile Banner</label>
                            @if ($bannerUrl)
                                <img src="{{ $bannerUrl }}" alt="Current banner" class="w-full h-16 object-cover rounded-lg border border-hairline/20">
                            @endif
                            <input id="banner" name="banner" type="file" data-crop-kind="banner" accept="image/jpeg,image/png,image/webp"
                                   class="block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                            <p class="text-[11px] text-ink-muted">Optimal: 1200×300 px (4:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                            <div data-crop-preview-for="banner" class="hidden space-y-1 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                <img src="" alt="Cropped banner preview" class="w-full h-14 rounded object-cover border border-accent/35">
                                <span data-crop-meta class="block font-mono text-[11px] text-accent"></span>
                            </div>
                            @if ($user->banner)
                                <label class="inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                    <input type="checkbox" name="remove_banner" value="1" data-crop-remove-for="banner" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                    <span>Remove banner</span>
                                </label>
                            @endif
                            <x-input-error :messages="$errors->get('banner')" class="mt-1" />
                        </div>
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
                    <h2 class="text-base font-semibold text-ink-strong">{{ $hasPassword ? 'Update Password' : 'Set Password' }}</h2>
                    <p class="text-xs text-ink-muted mt-0.5">
                        @if ($hasPassword)
                            Use a strong, unique password to keep your account secure.
                        @else
                            You signed in with Google and don't have a password yet. Set one below to also sign in with your email or username.
                        @endif
                    </p>
                </div>

                @if (session('status') === 'password-updated')
                    <div class="rounded-lg bg-accent/15 border border-accent/40 px-4 py-2.5 text-xs text-accent">
                        Password updated.
                    </div>
                @elseif (session('status') === 'password-set')
                    <div class="rounded-lg bg-accent/15 border border-accent/40 px-4 py-2.5 text-xs text-accent">
                        Password set. You can now sign in with your email or username and password as well as Google.
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @if ($hasPassword)
                        <div>
                            <label for="update_password_current_password" class="block text-xs font-medium text-ink-strong mb-1.5">Current Password</label>
                            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                                   class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none" />
                            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
                        </div>
                    @endif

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
                            {{ $hasPassword ? 'Update Password' : 'Set Password' }}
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

                        <div class="flex items-center gap-3 shrink-0">
                            @if ($post->community && $post->community->canEditPost($user, $post))
                                <a href="{{ route('posts.edit', $post) }}" class="text-xs font-medium text-accent hover:underline">
                                    Edit
                                </a>
                            @endif
                            <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-danger hover:underline cursor-pointer shrink-0">
                                    Delete
                                </button>
                            </form>
                        </div>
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
            <div class="panel-elevated rounded-xl border border-hairline/20 overflow-hidden">
                <div class="h-20 w-full bg-gradient-to-br from-surface-alt via-canvas to-accent/20 overflow-hidden">
                    @if ($bannerUrl)
                        <img src="{{ $bannerUrl }}" alt="{{ $user->name }} banner" class="w-full h-full object-cover">
                    @endif
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex items-end gap-3.5 -mt-10">
                        <x-avatar :src="$avatarUrl" :name="$user->name" size="lg" shape="circle" class="ring-4 ring-surface bg-surface" />
                        <div class="min-w-0 pt-2">
                            <p class="font-semibold text-ink-strong truncate">{{ $user->name }}</p>
                            <p class="font-mono text-xs text-ink-muted truncate">{{ 'u/' . $cleanUsername }}</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-hairline/15 space-y-2 text-xs text-ink-muted">
                        <div class="flex items-center justify-between">
                            <span>Posts</span>
                            <span class="font-mono font-semibold text-ink-strong tabular-nums">{{ $userPosts->count() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Cake Day</span>
                            <time datetime="{{ $user->created_at?->toIso8601String() }}" data-local-time="{{ $user->created_at?->toIso8601String() }}" data-local-format="date" class="font-mono text-ink-strong">{{ $user->created_at?->format('M j, Y') }}</time>
                        </div>
                    </div>

                    <div class="pt-2 space-y-2">
                        <a href="{{ route('users.show', $user) }}"
                           class="block w-full text-center px-4 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow">
                            View Public Profile
                        </a>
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
            </div>
        </aside>
    </div>
</x-app-layout>
