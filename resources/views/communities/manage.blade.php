<x-app-layout active="communities">
    <div class="py-6 sm:py-8 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('communities.show', $community) }}" class="text-xs font-medium text-accent hover:underline">
                    ← Back to t/{{ $community->name }}
                </a>
                <h1 class="font-bold text-2xl text-ink-strong tracking-tight mt-0.5">
                    Moderation Hub · t/{{ $community->name }}
                </h1>
            </div>

            <a href="{{ route('communities.show', $community) }}"
               class="px-3.5 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-accent nav-hover-gold transition-colors">
                View Community
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[240px_1fr] gap-6">
        <!-- Mobile horizontal tabs -->
        <div class="flex lg:hidden items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            @foreach ($allowedTabs as $tabKey)
                @php
                    $tabLabel = match ($tabKey) {
                        'settings' => 'Settings',
                        'roles' => 'Roles',
                        'members' => 'Members & Bans',
                        'requests' => 'Join Requests (' . $joinRequests->count() . ')',
                        'queue' => 'Post Queue (' . $pendingPosts->count() . ')',
                        default => ucfirst($tabKey),
                    };
                @endphp
                <a href="{{ route('communities.manage', [$community, 'tab' => $tabKey]) }}"
                   class="shrink-0 px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === $tabKey ? 'bg-accent text-accent-ink' : 'bg-surface text-ink border border-hairline/20 nav-hover-gold' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        <!-- Desktop vertical rail -->
        <aside class="hidden lg:block lg:sticky lg:top-20 self-start">
            <nav class="panel-elevated rounded-xl border border-hairline/20 p-3 space-y-1">
                <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-ink-muted">Moderation</p>
                @foreach ($allowedTabs as $tabKey)
                    @php
                        $tabName = match ($tabKey) {
                            'settings' => 'Community Settings',
                            'roles' => 'Custom Roles',
                            'members' => 'Members & Bans',
                            'requests' => 'Join Requests',
                            'queue' => 'Post Queue',
                            default => ucfirst($tabKey),
                        };
                        $tabCount = match ($tabKey) {
                            'requests' => $joinRequests->count(),
                            'queue' => $pendingPosts->count(),
                            default => null,
                        };
                    @endphp
                    <a href="{{ route('communities.manage', [$community, 'tab' => $tabKey]) }}"
                       class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === $tabKey ? 'bg-accent text-accent-ink' : 'text-ink nav-hover-gold' }}">
                        <span>{{ $tabName }}</span>
                        @if ($tabCount !== null)
                            <span class="font-mono px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === $tabKey ? 'bg-accent-ink/15 text-accent-ink' : 'bg-surface-alt text-accent border border-hairline/20' }}">
                                {{ $tabCount }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="space-y-6 min-w-0">
            @if (session('status'))
                <div class="rounded-xl bg-accent/15 border border-accent/40 px-4 py-3 text-sm text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-danger/10 border border-danger/40 p-4 text-sm text-danger">
                    <p class="font-semibold">Please fix the following errors:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5 text-ink">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($activeTab === 'settings' && $isAdmin)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <h3 class="text-lg font-semibold text-ink-strong">Community Settings</h3>
                    <form method="POST" action="{{ route('communities.settings.update', $community) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-2 border-b border-hairline/15">
                            <div class="space-y-2">
                                <label for="manage_avatar" class="block text-xs font-medium text-ink-strong">Community Avatar</label>
                                <div class="flex items-center gap-3">
                                    <x-avatar :src="$community->avatar_url" :name="$community->name" size="lg" shape="rounded" />
                                    <input id="manage_avatar" name="avatar" type="file" data-crop-kind="community-avatar" accept="image/jpeg,image/png,image/webp"
                                           class="block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                                </div>
                                <p class="text-[11px] text-ink-muted">Optimal: 256×256 px (1:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="manage_avatar" class="hidden flex items-center gap-2.5 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped avatar preview" class="w-10 h-10 rounded-lg object-cover border border-accent/35">
                                    <span data-crop-meta class="font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($community->avatar)
                                    <label class="inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_avatar" value="1" data-crop-remove-for="manage_avatar" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                        <span>Remove current avatar</span>
                                    </label>
                                @endif
                            </div>

                            <div class="space-y-2">
                                <label for="manage_banner" class="block text-xs font-medium text-ink-strong">Community Banner</label>
                                @if ($community->banner_url)
                                    <img src="{{ $community->banner_url }}" alt="Community banner" class="w-full h-16 object-cover rounded-lg border border-hairline/20">
                                @endif
                                <input id="manage_banner" name="banner" type="file" data-crop-kind="banner" accept="image/jpeg,image/png,image/webp"
                                       class="block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                                <p class="text-[11px] text-ink-muted">Optimal: 1200×300 px (4:1) · Max 2 MB · Cropped &amp; optimized automatically</p>
                                <div data-crop-preview-for="manage_banner" class="hidden space-y-1 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                                    <img src="" alt="Cropped banner preview" class="w-full h-14 rounded object-cover border border-accent/35">
                                    <span data-crop-meta class="block font-mono text-[11px] text-accent"></span>
                                </div>
                                @if ($community->banner)
                                    <label class="inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                                        <input type="checkbox" name="remove_banner" value="1" data-crop-remove-for="manage_banner" class="rounded bg-surface-alt border-hairline/35 text-danger focus:ring-danger">
                                        <span>Remove current banner</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-medium text-ink-strong">Description</label>
                            <textarea id="description" name="description" rows="3"
                                      class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">{{ old('description', $community->description) }}</textarea>
                        </div>

                        <div>
                            <label for="visibility" class="block text-sm font-medium text-ink-strong">Visibility</label>
                            <select id="visibility" name="visibility"
                                    class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">
                                <option value="public" @selected(old('visibility', $community->visibility) === 'public')>
                                    Public — visible on homepage &amp; open to all logged-in users
                                </option>
                                <option value="private" @selected(old('visibility', $community->visibility) === 'private')>
                                    Private — members only (join requests required)
                                </option>
                            </select>
                        </div>

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="require_post_approval" value="1"
                                   @checked(old('require_post_approval', $community->require_post_approval))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Require post approval (approve-first)</span>
                                <span class="block text-xs text-ink-muted">
                                    Disabling this will automatically approve all currently pending posts.
                                </span>
                            </span>
                        </label>

                        <button type="submit"
                                class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                            Save Settings
                        </button>
                    </form>
                </section>
            @elseif ($activeTab === 'roles' && $isAdmin)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <h3 class="text-lg font-semibold text-ink-strong">Create Custom Moderator Role</h3>
                    <form method="POST" action="{{ route('communities.roles.store', $community) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="role_name" class="block text-sm font-medium text-ink-strong">Role Name</label>
                                <input id="role_name" name="name" type="text" required placeholder="e.g. Post Moderator"
                                       class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm" />
                            </div>
                            <div>
                                <label for="role_color" class="block text-sm font-medium text-ink-strong">Badge Color</label>
                                <select id="role_color" name="color"
                                        class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">
                                    @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                        <option value="{{ $colorKey }}">{{ $colorLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-sm text-ink">
                            @foreach (\App\Models\CommunityRole::PERMISSIONS as $perm)
                                <label class="flex items-center gap-2 p-2.5 rounded-lg bg-surface-alt border border-hairline/20 cursor-pointer">
                                    <input type="checkbox" name="{{ $perm }}" value="1"
                                           class="rounded bg-surface border-hairline/35 text-accent focus:ring-accent" />
                                    <span>{{ str_replace('_', ' ', ucfirst($perm)) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <button type="submit"
                                class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                            Create Role
                        </button>
                    </form>
                </section>

                <section class="space-y-4">
                    @forelse ($roles as $role)
                        <div class="panel-elevated p-5 rounded-xl border border-hairline/20 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <x-role-badge :roles="[$role]" />
                                    <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $role->users_count }} assigned</span>
                                </div>
                                <form method="POST" action="{{ route('communities.roles.destroy', [$community, $role]) }}"
                                      onsubmit="return confirm('Delete this role?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-danger hover:underline cursor-pointer">Delete Role</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('communities.roles.update', [$community, $role]) }}" class="space-y-3">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <input type="text" name="name" value="{{ $role->name }}" required
                                           class="bg-surface-alt border border-hairline/25 text-ink-strong text-sm rounded-lg px-3 py-1.5" />
                                    <select name="color"
                                            class="bg-surface-alt border border-hairline/25 text-ink-strong text-sm rounded-lg px-3 py-1.5">
                                        @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                            <option value="{{ $colorKey }}" @selected($role->color === $colorKey)>{{ $colorLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 text-xs text-ink">
                                    @foreach (\App\Models\CommunityRole::PERMISSIONS as $perm)
                                        <label class="flex items-center gap-2 p-2 rounded-lg bg-surface-alt border border-hairline/20 cursor-pointer">
                                            <input type="checkbox" name="{{ $perm }}" value="1" @checked($role->{$perm})
                                                   class="rounded bg-surface border-hairline/35 text-accent" />
                                            <span>{{ str_replace('_', ' ', ucfirst($perm)) }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <button type="submit"
                                        class="px-4 py-1.5 bg-surface-alt border border-hairline/30 text-accent text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                                    Update Role
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="panel-elevated p-6 rounded-xl border border-hairline/20 text-sm text-ink-muted">
                            No custom roles yet. Create one above to delegate moderation.
                        </div>
                    @endforelse
                </section>
            @elseif ($activeTab === 'members')
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <h3 class="text-lg font-semibold text-ink-strong">Members ({{ $members->count() }})</h3>

                    <div class="space-y-4">
                        @foreach ($members as $member)
                            @php
                                $badge = $badgesByUser[$member->id] ?? ['is_admin' => false, 'roles' => collect()];
                                $memberRoleIds = $badge['roles']->pluck('id')->all();
                                $canModTarget = $community->canModerateMember(auth()->user(), $member);
                            @endphp
                            <div class="p-4 rounded-xl bg-surface-alt border border-hairline/20 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-ink-strong">{{ $member->name }}</span>
                                        <span class="font-mono text-xs text-ink-muted">{{ '@' . ($member->username ?? $member->name) }}</span>
                                        @if ($community->isCreator($member))
                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-accent text-accent-ink">
                                                Creator
                                            </span>
                                        @endif
                                        <x-role-badge :is-admin="$badge['is_admin']" :roles="$badge['roles']" />
                                    </div>

                                    @if ($canModTarget)
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($canKick)
                                                <form method="POST" action="{{ route('communities.members.kick', [$community, $member]) }}"
                                                      onsubmit="return confirm('Kick this member?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                            class="badge-role-amber px-3 py-1 bg-amber-500/15 border border-amber-400/40 text-amber-300 text-xs font-semibold rounded-lg hover:bg-amber-500/25 cursor-pointer">
                                                        Kick
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if ($isAdmin && ! $community->isCreator($member))
                                    <form method="POST" action="{{ route('communities.members.roles.sync', [$community, $member]) }}" class="space-y-2 pt-2 border-t border-hairline/15">
                                        @csrf @method('PUT')
                                        <div class="flex flex-wrap items-center gap-3 text-xs text-ink">
                                            @if ($isCreator || ! $badge['is_admin'])
                                                <label class="flex items-center gap-1.5 cursor-pointer text-accent font-semibold">
                                                    <input type="checkbox" name="is_admin" value="1" @checked($badge['is_admin'])
                                                           class="rounded bg-surface border-hairline/35 text-accent" />
                                                    <span>Admin</span>
                                                </label>
                                            @else
                                                <input type="hidden" name="is_admin" value="1" />
                                            @endif

                                            @foreach ($roles as $role)
                                                <label class="flex items-center gap-1.5 cursor-pointer">
                                                    <input type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                                           @checked(in_array($role->id, $memberRoleIds, true))
                                                           class="rounded bg-surface border-hairline/35 text-accent" />
                                                    <span>{{ $role->name }}</span>
                                                </label>
                                            @endforeach

                                            <button type="submit"
                                                    class="px-3 py-1 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg cursor-pointer">
                                                Save Roles
                                            </button>
                                        </div>
                                    </form>
                                @endif

                                @if ($canBan && $canModTarget)
                                    <form method="POST" action="{{ route('communities.members.ban', [$community, $member]) }}"
                                          class="flex flex-wrap items-center gap-2 pt-2 border-t border-hairline/15 text-xs">
                                        @csrf
                                        <select name="duration" class="bg-surface border border-danger/35 text-ink-strong rounded-lg px-2.5 py-1 text-xs">
                                            <option value="1d">Ban 1 day</option>
                                            <option value="7d">Ban 7 days</option>
                                            <option value="30d">Ban 30 days</option>
                                            <option value="permanent">Permanent ban</option>
                                        </select>
                                        <input type="text" name="reason" placeholder="Reason (optional)"
                                               class="flex-1 min-w-[160px] bg-surface border border-danger/35 text-ink-strong placeholder-ink-muted rounded-lg px-2.5 py-1 text-xs" />
                                        <button type="submit"
                                                class="px-3 py-1 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 font-semibold rounded-lg cursor-pointer">
                                            Ban
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                @if ($isAdmin || $canBan)
                    <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-3">
                        <h3 class="text-lg font-semibold text-ink-strong">Active Bans ({{ $activeBans->count() }})</h3>
                        @forelse ($activeBans as $ban)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-lg bg-surface-alt border border-danger/25">
                                <div class="text-sm">
                                    <span class="font-semibold text-ink-strong">{{ $ban->user->name }}</span>
                                    <span class="font-mono text-xs text-ink-muted ml-2">
                                        {{ $ban->expires_at ? 'Expires ' . $ban->expires_at->diffForHumans() : 'Permanent' }}
                                    </span>
                                    @if ($ban->reason)
                                        <p class="text-xs text-danger mt-0.5">Reason: {{ $ban->reason }}</p>
                                    @endif
                                </div>
                                @if ($canBan)
                                    <form method="POST" action="{{ route('communities.bans.destroy', [$community, $ban->user]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1 bg-surface border border-hairline/25 text-accent text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                                            Unban
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-ink-muted">No active bans.</p>
                        @endforelse
                    </section>
                @endif
            @elseif ($activeTab === 'requests' && $canManageRequests)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-3">
                    <h3 class="text-lg font-semibold text-ink-strong">Pending Join Requests ({{ $joinRequests->count() }})</h3>
                    @forelse ($joinRequests as $req)
                        <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-surface-alt border border-hairline/20">
                            <div>
                                <p class="font-semibold text-ink-strong">{{ $req->user->name }}</p>
                                <p class="font-mono text-xs text-ink-muted">Requested {{ $req->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('communities.requests.approve', [$community, $req]) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('communities.requests.reject', [$community, $req]) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold rounded-lg cursor-pointer">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">No pending join requests.</p>
                    @endforelse
                </section>
            @elseif ($activeTab === 'queue' && $canApprovePosts)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <div>
                        <h3 class="text-lg font-semibold text-ink-strong">Pending Posts ({{ $pendingPosts->count() }})</h3>
                        <p class="text-xs text-ink-muted mt-0.5">Review posts before they appear in t/{{ $community->name }}.</p>
                    </div>
                    @forelse ($pendingPosts as $pendingPost)
                        <div class="p-4 rounded-xl bg-surface-alt border border-hairline/20 space-y-3">
                            <div>
                                <a href="{{ route('posts.show', $pendingPost) }}" class="font-semibold text-ink-strong hover:text-accent transition-colors">
                                    {{ $pendingPost->title }}
                                </a>
                                <p class="font-mono text-xs text-ink-muted mt-0.5">
                                    by {{ $pendingPost->user->name }} · {{ $pendingPost->created_at->diffForHumans() }}
                                </p>
                                @if ($pendingPost->body)
                                    <p class="text-sm text-ink mt-2 max-w-[65ch]">{{ \Illuminate\Support\Str::limit($pendingPost->body, 220) }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('communities.posts.approve', [$community, $pendingPost]) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg cursor-pointer">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('communities.posts.reject', [$community, $pendingPost]) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="text" name="rejection_reason" placeholder="Optional rejection reason"
                                           class="bg-surface border border-danger/35 text-ink-strong placeholder-ink-muted text-xs rounded-lg px-2.5 py-1.5" />
                                    <button type="submit"
                                            class="px-3.5 py-1.5 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-semibold rounded-lg cursor-pointer">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">No posts waiting for approval.</p>
                    @endforelse
                </section>
            @endif
        </div>
        </div>
    </div>
</x-app-layout>
