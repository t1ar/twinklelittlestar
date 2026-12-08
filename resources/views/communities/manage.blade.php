<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('communities.show', $community) }}" class="text-xs text-[#F0D79A] hover:underline">
                    ← Back to t/{{ $community->name }}
                </a>
                <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight mt-0.5">
                    Manage t/{{ $community->name }}
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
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
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors {{ $activeTab === $tabKey ? 'bg-[#D4B06A] text-[#764E00]' : 'bg-[#060914] text-[#F0D79A] border border-[#D4B06A]/30 nav-hover-gold' }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-[#D4B06A]/15 border border-[#D4B06A]/40 px-4 py-3 text-sm text-[#F0D79A]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-red-950/60 border border-red-500/40 p-4 text-sm text-red-200">
                <p class="font-semibold text-red-100">Please fix the following errors:</p>
                <ul class="mt-1 list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($activeTab === 'settings' && $isAdmin)
            <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-4">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">Community Settings</h3>
                <form method="POST" action="{{ route('communities.settings.update', $community) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="description" class="block text-sm font-medium text-[#F0D79A]">Description</label>
                        <textarea id="description" name="description" rows="3"
                                  class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">{{ old('description', $community->description) }}</textarea>
                    </div>

                    <div>
                        <label for="visibility" class="block text-sm font-medium text-[#F0D79A]">Visibility</label>
                        <select id="visibility" name="visibility"
                                class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">
                            <option value="public" @selected(old('visibility', $community->visibility) === 'public')>
                                Public — visible on homepage &amp; open to all logged-in users
                            </option>
                            <option value="private" @selected(old('visibility', $community->visibility) === 'private')>
                                Private — members only (join requests required)
                            </option>
                        </select>
                    </div>

                    <label class="flex items-start gap-2.5 text-sm text-[#C7D2E0] cursor-pointer">
                        <input type="checkbox" name="require_post_approval" value="1"
                               @checked(old('require_post_approval', $community->require_post_approval))
                               class="mt-0.5 rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                        <span>
                            <span class="font-medium text-[#FFFFFF]">Require post approval (approve-first)</span>
                            <span class="block text-xs text-[#C7D2E0]/75">
                                Disabling this will automatically approve all currently pending posts.
                            </span>
                        </span>
                    </label>

                    <button type="submit"
                            class="px-5 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                        Save Settings
                    </button>
                </form>
            </section>
        @elseif ($activeTab === 'roles' && $isAdmin)
            <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-4">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">Create Custom Moderator Role</h3>
                <form method="POST" action="{{ route('communities.roles.store', $community) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="role_name" class="block text-sm font-medium text-[#F0D79A]">Role Name</label>
                            <input id="role_name" name="name" type="text" required placeholder="e.g. Post Moderator"
                                   class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm" />
                        </div>
                        <div>
                            <label for="role_color" class="block text-sm font-medium text-[#F0D79A]">Badge Color</label>
                            <select id="role_color" name="color"
                                    class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">
                                @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                    <option value="{{ $colorKey }}">{{ $colorLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-sm text-[#C7D2E0]">
                        @foreach (\App\Models\CommunityRole::PERMISSIONS as $perm)
                            <label class="flex items-center gap-2 p-2.5 rounded-lg bg-[#060914] border border-[#D4B06A]/20 cursor-pointer">
                                <input type="checkbox" name="{{ $perm }}" value="1"
                                       class="rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                                <span>{{ str_replace('_', ' ', ucfirst($perm)) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit"
                            class="px-5 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                        Create Role
                    </button>
                </form>
            </section>

            <section class="space-y-4">
                @forelse ($roles as $role)
                    <div class="panel-elevated p-5 rounded-xl border border-[#D4B06A]/15 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-role-badge :roles="[$role]" />
                                <span class="text-xs text-[#C7D2E0]/75">{{ $role->users_count }} assigned</span>
                            </div>
                            <form method="POST" action="{{ route('communities.roles.destroy', [$community, $role]) }}"
                                  onsubmit="return confirm('Delete this role?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Delete Role</button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('communities.roles.update', [$community, $role]) }}" class="space-y-3">
                            @csrf @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <input type="text" name="name" value="{{ $role->name }}" required
                                       class="bg-[#060914] border border-[#D4B06A]/35 text-[#FFFFFF] text-sm rounded-lg px-3 py-1.5" />
                                <select name="color"
                                        class="bg-[#060914] border border-[#D4B06A]/35 text-[#FFFFFF] text-sm rounded-lg px-3 py-1.5">
                                    @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                        <option value="{{ $colorKey }}" @selected($role->color === $colorKey)>{{ $colorLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 text-xs text-[#C7D2E0]">
                                @foreach (\App\Models\CommunityRole::PERMISSIONS as $perm)
                                    <label class="flex items-center gap-2 p-2 rounded-lg bg-[#060914] border border-[#D4B06A]/20 cursor-pointer">
                                        <input type="checkbox" name="{{ $perm }}" value="1" @checked($role->{$perm})
                                               class="rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A]" />
                                        <span>{{ str_replace('_', ' ', ucfirst($perm)) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <button type="submit"
                                    class="px-4 py-1.5 bg-[#060914] border border-[#D4B06A]/45 text-[#F0D79A] text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                                Update Role
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/15 text-sm text-[#C7D2E0]">
                        No custom roles yet. Create one above to delegate moderation.
                    </div>
                @endforelse
            </section>
        @elseif ($activeTab === 'members')
            <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-4">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">Members ({{ $members->count() }})</h3>

                <div class="space-y-4">
                    @foreach ($members as $member)
                        @php
                            $badge = $badgesByUser[$member->id] ?? ['is_admin' => false, 'roles' => collect()];
                            $memberRoleIds = $badge['roles']->pluck('id')->all();
                            $canModTarget = $community->canModerateMember(auth()->user(), $member);
                        @endphp
                        <div class="p-4 rounded-xl bg-[#060914] border border-[#D4B06A]/20 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[#FFFFFF]">{{ $member->name }}</span>
                                    <span class="text-xs text-[#C7D2E0]/70">{{ '@' . ($member->username ?? $member->name) }}</span>
                                    @if ($community->isCreator($member))
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-[#D4B06A] text-[#764E00]">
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
                                                        class="px-3 py-1 bg-amber-950/60 border border-amber-400/40 text-amber-200 text-xs font-semibold rounded-lg hover:bg-amber-900/70 cursor-pointer">
                                                    Kick
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($isAdmin && ! $community->isCreator($member))
                                <form method="POST" action="{{ route('communities.members.roles.sync', [$community, $member]) }}" class="space-y-2 pt-2 border-t border-[#D4B06A]/15">
                                    @csrf @method('PUT')
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[#C7D2E0]">
                                        @if ($isCreator || ! $badge['is_admin'])
                                            <label class="flex items-center gap-1.5 cursor-pointer text-[#F0D79A] font-semibold">
                                                <input type="checkbox" name="is_admin" value="1" @checked($badge['is_admin'])
                                                       class="rounded bg-[#0A0D19] border-[#D4B06A]/45 text-[#D4B06A]" />
                                                <span>Admin</span>
                                            </label>
                                        @else
                                            <input type="hidden" name="is_admin" value="1" />
                                        @endif

                                        @foreach ($roles as $role)
                                            <label class="flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                                       @checked(in_array($role->id, $memberRoleIds, true))
                                                       class="rounded bg-[#0A0D19] border-[#D4B06A]/45 text-[#D4B06A]" />
                                                <span>{{ $role->name }}</span>
                                            </label>
                                        @endforeach

                                        <button type="submit"
                                                class="px-3 py-1 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold rounded-lg cursor-pointer">
                                            Save Roles
                                        </button>
                                    </div>
                                </form>
                            @endif

                            @if ($canBan && $canModTarget)
                                <form method="POST" action="{{ route('communities.members.ban', [$community, $member]) }}"
                                      class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#D4B06A]/15 text-xs">
                                    @csrf
                                    <select name="duration" class="bg-[#0A0D19] border border-red-400/35 text-[#FFFFFF] rounded-lg px-2.5 py-1 text-xs">
                                        <option value="1d">Ban 1 day</option>
                                        <option value="7d">Ban 7 days</option>
                                        <option value="30d">Ban 30 days</option>
                                        <option value="permanent">Permanent ban</option>
                                    </select>
                                    <input type="text" name="reason" placeholder="Reason (optional)"
                                           class="flex-1 min-w-[160px] bg-[#0A0D19] border border-red-400/35 text-[#FFFFFF] rounded-lg px-2.5 py-1 text-xs" />
                                    <button type="submit"
                                            class="px-3 py-1 bg-red-900/70 hover:bg-red-800 text-red-100 font-semibold rounded-lg cursor-pointer">
                                        Ban
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            @if ($isAdmin || $canBan)
                <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-3">
                    <h3 class="text-lg font-semibold text-[#FFFFFF]">Active Bans ({{ $activeBans->count() }})</h3>
                    @forelse ($activeBans as $ban)
                        <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-lg bg-[#060914] border border-red-500/25">
                            <div class="text-sm">
                                <span class="font-semibold text-[#FFFFFF]">{{ $ban->user->name }}</span>
                                <span class="text-xs text-[#C7D2E0]/75 ml-2">
                                    {{ $ban->expires_at ? 'Expires ' . $ban->expires_at->diffForHumans() : 'Permanent' }}
                                </span>
                                @if ($ban->reason)
                                    <p class="text-xs text-red-200/85 mt-0.5">Reason: {{ $ban->reason }}</p>
                                @endif
                            </div>
                            @if ($canBan)
                                <form method="POST" action="{{ route('communities.bans.destroy', [$community, $ban->user]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1 bg-[#0A0D19] border border-[#D4B06A]/35 text-[#F0D79A] text-xs font-semibold rounded-lg nav-hover-gold cursor-pointer">
                                        Unban
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-[#C7D2E0]/75">No active bans.</p>
                    @endforelse
                </section>
            @endif
        @elseif ($activeTab === 'requests' && $canManageRequests)
            <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-3">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">Pending Join Requests ({{ $joinRequests->count() }})</h3>
                @forelse ($joinRequests as $req)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-[#060914] border border-[#D4B06A]/20">
                        <div>
                            <p class="font-semibold text-[#FFFFFF]">{{ $req->user->name }}</p>
                            <p class="text-xs text-[#C7D2E0]/75">Requested {{ $req->created_at->diffForHumans() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('communities.requests.approve', [$community, $req]) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold rounded-lg cursor-pointer">
                                    Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('communities.requests.reject', [$community, $req]) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-red-900/70 hover:bg-red-800 text-red-100 text-xs font-semibold rounded-lg cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[#C7D2E0]/75">No pending join requests.</p>
                @endforelse
            </section>
        @elseif ($activeTab === 'queue' && $canApprovePosts)
            <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-4">
                <h3 class="text-lg font-semibold text-[#FFFFFF]">Pending Posts ({{ $pendingPosts->count() }})</h3>
                @forelse ($pendingPosts as $pendingPost)
                    <div class="p-4 rounded-xl bg-[#060914] border border-[#D4B06A]/20 space-y-3">
                        <div>
                            <a href="{{ route('posts.show', $pendingPost) }}" class="font-semibold text-[#FFFFFF] hover:text-[#F0D79A]">
                                {{ $pendingPost->title }}
                            </a>
                            <p class="text-xs text-[#C7D2E0]/75">
                                by {{ $pendingPost->user->name }} · {{ $pendingPost->created_at->diffForHumans() }}
                            </p>
                            @if ($pendingPost->body)
                                <p class="text-sm text-[#C7D2E0] mt-2">{{ \Illuminate\Support\Str::limit($pendingPost->body, 220) }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('communities.posts.approve', [$community, $pendingPost]) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold rounded-lg cursor-pointer">
                                    Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('communities.posts.reject', [$community, $pendingPost]) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="text" name="rejection_reason" placeholder="Optional rejection reason"
                                       class="bg-[#0A0D19] border border-red-400/35 text-[#FFFFFF] text-xs rounded-lg px-2.5 py-1.5" />
                                <button type="submit"
                                        class="px-3.5 py-1.5 bg-red-900/70 hover:bg-red-800 text-red-100 text-xs font-semibold rounded-lg cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[#C7D2E0]/75">No posts waiting for approval.</p>
                @endforelse
            </section>
        @endif
    </div>
</x-app-layout>
