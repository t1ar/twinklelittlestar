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
                        'rules' => 'Rules (' . $rules->count() . ')',
                        'links' => 'Links & Buttons (' . $links->count() . ')',
                        'flairs' => 'Post Flairs (' . $flairs->count() . ')',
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
                            'rules' => 'Rules',
                            'links' => 'Links & Buttons',
                            'flairs' => 'Post Flairs',
                            'members' => 'Members & Bans',
                            'requests' => 'Join Requests',
                            'queue' => 'Post Queue',
                            default => ucfirst($tabKey),
                        };
                        $tabCount = match ($tabKey) {
                            'rules' => $rules->count(),
                            'links' => $links->count(),
                            'flairs' => $flairs->count(),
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

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="hidden" name="chat_enabled" value="0" />
                            <input type="checkbox" name="chat_enabled" value="1"
                                   @checked(old('chat_enabled', $community->chat_enabled))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Enable Community Group Chat</span>
                                <span class="block text-xs text-ink-muted">
                                    Allow community members to chat together in real time.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="hidden" name="require_post_flair" value="0" />
                            <input type="checkbox" name="require_post_flair" value="1"
                                   @checked(old('require_post_flair', $community->require_post_flair))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Require a post flair on new posts</span>
                                <span class="block text-xs text-ink-muted">
                                    Members must pick a flair when creating posts (when flairs are available).
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="hidden" name="allow_polls" value="0" />
                            <input type="checkbox" name="allow_polls" value="1"
                                   @checked(old('allow_polls', $community->allow_polls ?? true))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Allow Polls in posts</span>
                                <span class="block text-xs text-ink-muted">
                                    Let members attach interactive polls to their posts.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="hidden" name="allow_tierlists" value="0" />
                            <input type="checkbox" name="allow_tierlists" value="1"
                                   @checked(old('allow_tierlists', $community->allow_tierlists ?? true))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Allow Tier Lists in posts</span>
                                <span class="block text-xs text-ink-muted">
                                    Let members create and remix tier lists in their posts.
                                </span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                            <input type="hidden" name="allow_comment_images" value="0" />
                            <input type="checkbox" name="allow_comment_images" value="1"
                                   @checked(old('allow_comment_images', $community->allow_comment_images ?? true))
                                   class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>
                                <span class="font-medium text-ink-strong">Allow images in comments</span>
                                <span class="block text-xs text-ink-muted">
                                    Let commenters attach an image to comments and replies.
                                </span>
                            </span>
                        </label>

                        <button type="submit"
                                class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                            Save Settings
                        </button>
                    </form>
                </section>

                @if ($isCreator || $isDeveloper)
                    @if ($isCreator)
                        <section x-data="{
                                     deleteModalOpen: @js($errors->communityDeletion->any()),
                                     confirmName: @js(old('confirm_name', '')),
                                     expectedName: @js($community->name),
                                 }"
                                 @keydown.escape.window="deleteModalOpen = false"
                                 class="panel-elevated p-5 sm:p-6 rounded-xl border border-danger/35 space-y-3 mt-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-bold text-danger">Danger Zone</h3>
                                    <p class="text-xs text-ink-muted mt-0.5">
                                        Schedule <span class="font-mono text-ink-strong">t/{{ $community->name }}</span> for deletion. It will be hidden immediately and permanently purged after {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days unless you restore it.
                                    </p>
                                </div>
                                <button type="button"
                                        @click="deleteModalOpen = true"
                                        class="px-4 py-2 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-bold rounded-lg cursor-pointer">
                                    Delete Community
                                </button>
                            </div>

                            <!-- Creator Confirmation Modal -->
                            <div x-show="deleteModalOpen"
                                 x-transition.opacity.duration.150ms
                                 style="display: none;"
                                 role="dialog"
                                 aria-modal="true"
                                 aria-label="Confirm community deletion"
                                 @click.self="deleteModalOpen = false"
                                 class="fixed inset-0 z-50 bg-canvas/80 backdrop-blur-sm flex items-center justify-center p-4">
                                <div class="panel-elevated w-full max-w-md rounded-2xl border border-danger/40 p-5 sm:p-6 space-y-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <h4 class="text-base font-bold text-danger">Delete t/{{ $community->name }}?</h4>
                                        <button type="button" @click="deleteModalOpen = false" aria-label="Close modal"
                                                class="w-8 h-8 rounded-full bg-surface-alt border border-hairline/25 text-ink-muted hover:text-accent flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
                                    </div>

                                    <div class="text-xs text-ink-muted space-y-2 leading-relaxed">
                                        <p>
                                            This immediately hides <span class="font-mono text-ink-strong">t/{{ $community->name }}</span> and all of its posts, comments, and chat from everyone.
                                        </p>
                                        <p>
                                            The community name remains reserved during the <span class="font-semibold text-ink-strong">{{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }}-day grace period</span>. You can restore it from your Communities page or by visiting its URL directly. After {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days, it will be permanently deleted.
                                        </p>
                                    </div>

                                    <form method="POST" action="{{ route('communities.destroy', $community) }}" class="space-y-4">
                                        @csrf
                                        @method('DELETE')

                                        <div>
                                            <label for="confirm_community_name" class="block text-xs font-medium text-ink-strong mb-1.5">
                                                Type <span class="font-mono text-danger">{{ $community->name }}</span> to confirm
                                            </label>
                                            <input id="confirm_community_name"
                                                   name="confirm_name"
                                                   type="text"
                                                   x-model="confirmName"
                                                   autocomplete="off"
                                                   placeholder="{{ $community->name }}"
                                                   class="w-full bg-surface-alt border border-danger/35 focus:border-danger text-ink-strong placeholder-ink-muted text-sm px-3 py-2 rounded-lg focus:outline-none font-mono" />
                                            <x-input-error :messages="$errors->communityDeletion->get('confirm_name')" class="mt-1.5" />
                                        </div>

                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button"
                                                    @click="deleteModalOpen = false"
                                                    class="px-4 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-ink nav-hover-gold cursor-pointer">
                                                Cancel
                                            </button>
                                            <button type="submit"
                                                    :disabled="confirmName !== expectedName"
                                                    :class="confirmName !== expectedName ? 'opacity-50 cursor-not-allowed' : 'hover:bg-danger/25 cursor-pointer'"
                                                    class="px-4 py-2 bg-danger/15 text-danger border border-danger/40 text-xs font-bold rounded-lg transition-colors">
                                                Delete Community
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </section>
                    @else
                        <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-danger/35 space-y-3 mt-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-bold text-danger">Developer Danger Zone</h3>
                                    <p class="text-xs text-ink-muted mt-0.5">
                                        Move <span class="font-mono text-ink-strong">t/{{ $community->name }}</span> to Trash for {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days. You can restore or permanently force-delete it from the Developer Console.
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('dev.communities.destroy', $community) }}"
                                      onsubmit="return confirm('Move this community to Trash for {{ \App\Models\Community::SOFT_DELETE_GRACE_DAYS }} days? You can restore or force-delete it from /dev.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-4 py-2 bg-danger/15 hover:bg-danger/25 text-danger border border-danger/40 text-xs font-bold rounded-lg cursor-pointer">
                                        Move to Trash
                                    </button>
                                </form>
                            </div>
                        </section>
                    @endif
                @endif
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
            @elseif ($activeTab === 'rules' && $isAdmin)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-semibold text-ink-strong">Community Rules</h3>
                            <p class="text-xs text-ink-muted mt-0.5">Shown on the right rail of community, post, and create-post pages with descriptions collapsed by default.</p>
                        </div>
                        <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $rules->count() }} / {{ \App\Models\CommunityRule::MAX_PER_COMMUNITY }}</span>
                    </div>

                    <form method="POST" action="{{ route('communities.rules.store', $community) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="rule_title" class="block text-xs font-medium text-ink-strong mb-1">Rule Title</label>
                            <input id="rule_title" name="title" type="text" maxlength="120" required
                                   value="{{ old('title') }}"
                                   placeholder="e.g. Be respectful and constructive"
                                   class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                        </div>
                        <div>
                            <label for="rule_description" class="block text-xs font-medium text-ink-strong mb-1">Description (optional)</label>
                            <textarea id="rule_description" name="description" rows="2" maxlength="1000"
                                      placeholder="Explain what this rule covers..."
                                      class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">{{ old('description') }}</textarea>
                        </div>
                        <button type="submit"
                                class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                            Add Rule
                        </button>
                    </form>
                </section>

                <section class="space-y-3">
                    @forelse ($rules as $idx => $rule)
                        <div x-data="{ editing: false }" class="panel-elevated p-4 sm:p-5 rounded-xl border border-hairline/20 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-accent tabular-nums">{{ $idx + 1 }}.</span>
                                        <h4 class="font-semibold text-sm text-ink-strong">{{ $rule->title }}</h4>
                                    </div>
                                    @if ($rule->description)
                                        <p class="mt-1 text-xs text-ink-muted whitespace-pre-line">{{ $rule->description }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($idx > 0)
                                        <form method="POST" action="{{ route('communities.rules.move', [$community, $rule]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="up" />
                                            <button type="submit" aria-label="Move rule up"
                                                    class="px-2 py-1 rounded bg-surface-alt border border-hairline/25 text-xs text-ink hover:text-accent cursor-pointer">↑</button>
                                        </form>
                                    @endif
                                    @if ($idx < $rules->count() - 1)
                                        <form method="POST" action="{{ route('communities.rules.move', [$community, $rule]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="down" />
                                            <button type="submit" aria-label="Move rule down"
                                                    class="px-2 py-1 rounded bg-surface-alt border border-hairline/25 text-xs text-ink hover:text-accent cursor-pointer">↓</button>
                                        </form>
                                    @endif
                                    <button type="button" @click="editing = !editing"
                                            class="px-2.5 py-1 rounded bg-surface-alt border border-hairline/25 text-xs font-semibold text-accent nav-hover-gold cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('communities.rules.destroy', [$community, $rule]) }}"
                                          onsubmit="return confirm('Delete this rule?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded bg-danger/10 border border-danger/35 text-xs font-semibold text-danger cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editing" style="display: none;" method="POST" action="{{ route('communities.rules.update', [$community, $rule]) }}"
                                  class="pt-3 border-t border-hairline/15 space-y-3">
                                @csrf @method('PUT')
                                <input type="text" name="title" value="{{ $rule->title }}" maxlength="120" required
                                       class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                                <textarea name="description" rows="2" maxlength="1000"
                                          class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">{{ $rule->description }}</textarea>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                        Save Rule
                                    </button>
                                    <button type="button" @click="editing = false" class="px-3 py-1.5 text-xs text-ink-muted hover:text-ink-strong cursor-pointer">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="panel-elevated p-6 rounded-xl border border-hairline/20 text-sm text-ink-muted">
                            No rules yet. Add your first rule above.
                        </div>
                    @endforelse
                </section>
            @elseif ($activeTab === 'links' && $isAdmin)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-semibold text-ink-strong">Hyperlink Buttons</h3>
                            <p class="text-xs text-ink-muted mt-0.5">Add external link buttons (e.g. Wiki, Discord, Guidelines) displayed on the community right rail.</p>
                        </div>
                        <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $links->count() }} / {{ \App\Models\CommunityLink::MAX_PER_COMMUNITY }}</span>
                    </div>

                    <form method="POST" action="{{ route('communities.links.store', $community) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="link_label" class="block text-xs font-medium text-ink-strong mb-1">Button Label</label>
                                <input id="link_label" name="label" type="text" maxlength="60" required
                                       value="{{ old('label') }}"
                                       placeholder="e.g. Community Wiki"
                                       class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                            </div>
                            <div>
                                <label for="link_url" class="block text-xs font-medium text-ink-strong mb-1">URL (https:// or http://)</label>
                                <input id="link_url" name="url" type="url" maxlength="500" required
                                       value="{{ old('url') }}"
                                       placeholder="https://example.com"
                                       class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                            </div>
                            <div>
                                <label for="link_style" class="block text-xs font-medium text-ink-strong mb-1">Button Style</label>
                                <select id="link_style" name="style"
                                        class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">
                                    @foreach (\App\Models\CommunityLink::STYLES as $styleKey => $styleLabel)
                                        <option value="{{ $styleKey }}" @selected(old('style', 'outline') === $styleKey)>{{ $styleLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button type="submit"
                                class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                            Add Button
                        </button>
                    </form>
                </section>

                <section class="space-y-3">
                    @forelse ($links as $idx => $link)
                        <div x-data="{ editing: false }" class="panel-elevated p-4 sm:p-5 rounded-xl border border-hairline/20 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-sm text-ink-strong">{{ $link->label }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full border {{ $link->style === 'primary' ? 'bg-accent/15 text-accent border-accent/40' : 'bg-surface-alt text-ink-muted border-hairline/25' }}">
                                            {{ \App\Models\CommunityLink::STYLES[$link->style] ?? $link->style }}
                                        </span>
                                    </div>
                                    <p class="font-mono text-xs text-ink-muted truncate">{{ $link->url }}</p>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($idx > 0)
                                        <form method="POST" action="{{ route('communities.links.move', [$community, $link]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="up" />
                                            <button type="submit" aria-label="Move button up"
                                                    class="px-2 py-1 rounded bg-surface-alt border border-hairline/25 text-xs text-ink hover:text-accent cursor-pointer">↑</button>
                                        </form>
                                    @endif
                                    @if ($idx < $links->count() - 1)
                                        <form method="POST" action="{{ route('communities.links.move', [$community, $link]) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="down" />
                                            <button type="submit" aria-label="Move button down"
                                                    class="px-2 py-1 rounded bg-surface-alt border border-hairline/25 text-xs text-ink hover:text-accent cursor-pointer">↓</button>
                                        </form>
                                    @endif
                                    <button type="button" @click="editing = !editing"
                                            class="px-2.5 py-1 rounded bg-surface-alt border border-hairline/25 text-xs font-semibold text-accent nav-hover-gold cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('communities.links.destroy', [$community, $link]) }}"
                                          onsubmit="return confirm('Remove this button?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded bg-danger/10 border border-danger/35 text-xs font-semibold text-danger cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editing" style="display: none;" method="POST" action="{{ route('communities.links.update', [$community, $link]) }}"
                                  class="pt-3 border-t border-hairline/15 space-y-3">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <input type="text" name="label" value="{{ $link->label }}" maxlength="60" required
                                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                                    <input type="url" name="url" value="{{ $link->url }}" maxlength="500" required
                                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                                    <select name="style"
                                            class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">
                                        @foreach (\App\Models\CommunityLink::STYLES as $styleKey => $styleLabel)
                                            <option value="{{ $styleKey }}" @selected($link->style === $styleKey)>{{ $styleLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                        Save Button
                                    </button>
                                    <button type="button" @click="editing = false" class="px-3 py-1.5 text-xs text-ink-muted hover:text-ink-strong cursor-pointer">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="panel-elevated p-6 rounded-xl border border-hairline/20 text-sm text-ink-muted">
                            No hyperlink buttons yet. Add one above to show quick links on the right rail.
                        </div>
                    @endforelse
                </section>
            @elseif ($activeTab === 'flairs' && $isAdmin)
                <section class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-semibold text-ink-strong">Post Flairs</h3>
                            <p class="text-xs text-ink-muted mt-0.5">Categorize posts with colored tags. Enable &ldquo;Require a post flair&rdquo; in Community Settings to make flairs mandatory.</p>
                        </div>
                        <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $flairs->count() }} / {{ \App\Models\CommunityFlair::MAX_PER_COMMUNITY }}</span>
                    </div>

                    <form method="POST" action="{{ route('communities.flairs.store', $community) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="flair_name" class="block text-xs font-medium text-ink-strong mb-1">Flair Name</label>
                                <input id="flair_name" name="name" type="text" maxlength="40" required
                                       value="{{ old('name') }}"
                                       placeholder="e.g. Discussion, Showcase, Question"
                                       class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                            </div>
                            <div>
                                <label for="flair_color" class="block text-xs font-medium text-ink-strong mb-1">Color</label>
                                <select id="flair_color" name="color"
                                        class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">
                                    @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                        <option value="{{ $colorKey }}" @selected(old('color', 'gold') === $colorKey)>{{ $colorLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-ink cursor-pointer">
                            <input type="checkbox" name="is_mod_only" value="1" @checked(old('is_mod_only'))
                                   class="rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                            <span>Mod-only flair (only moderators and admins can assign this flair)</span>
                        </label>
                        <div>
                            <button type="submit"
                                    class="px-4 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                Create Flair
                            </button>
                        </div>
                    </form>
                </section>

                <section class="space-y-3">
                    @forelse ($flairs as $flair)
                        <div x-data="{ editing: false }" class="panel-elevated p-4 sm:p-5 rounded-xl border border-hairline/20 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <x-flair-badge :flair="$flair" :clickable="false" size="md" />
                                    @if ($flair->is_mod_only)
                                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-surface-alt text-ink-muted border border-hairline/25">
                                            Mod-only
                                        </span>
                                    @endif
                                    <span class="font-mono text-xs text-ink-muted tabular-nums">{{ $flair->posts_count }} posts</span>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="editing = !editing"
                                            class="px-2.5 py-1 rounded bg-surface-alt border border-hairline/25 text-xs font-semibold text-accent nav-hover-gold cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('communities.flairs.destroy', [$community, $flair]) }}"
                                          onsubmit="return confirm('Delete this flair? Existing posts will keep their content without this flair.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded bg-danger/10 border border-danger/35 text-xs font-semibold text-danger cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editing" style="display: none;" method="POST" action="{{ route('communities.flairs.update', [$community, $flair]) }}"
                                  class="pt-3 border-t border-hairline/15 space-y-3">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <input type="text" name="name" value="{{ $flair->name }}" maxlength="40" required
                                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm" />
                                    <select name="color"
                                            class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-sm">
                                        @foreach (\App\Models\CommunityRole::COLORS as $colorKey => $colorLabel)
                                            <option value="{{ $colorKey }}" @selected($flair->color === $colorKey)>{{ $colorLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="inline-flex items-center gap-2 text-xs text-ink cursor-pointer">
                                    <input type="checkbox" name="is_mod_only" value="1" @checked($flair->is_mod_only)
                                           class="rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                                    <span>Mod-only flair</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-3.5 py-1.5 bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold rounded-lg btn-glow cursor-pointer">
                                        Save Flair
                                    </button>
                                    <button type="button" @click="editing = false" class="px-3 py-1.5 text-xs text-ink-muted hover:text-ink-strong cursor-pointer">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="panel-elevated p-6 rounded-xl border border-hairline/20 text-sm text-ink-muted">
                            No post flairs yet. Create one above so members can tag their posts.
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
                                        <span class="font-mono text-xs text-ink-muted">{{ 'u/' . ($member->username ?? $member->name) }}</span>
                                        @if ($community->isCreator($member))
                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-accent text-accent-ink">
                                                Creator
                                            </span>
                                        @endif
                                        <x-role-badge
                                            :is-developer="$member->isDeveloper()"
                                            :is-admin="$badge['is_admin']"
                                            :roles="$badge['roles']" />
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

                                @php
                                    $canEditMemberRoles = $isAdmin
                                        && (! $member->isDeveloper() || auth()->id() === $member->id)
                                        && (! $community->isCreator($member) || $isDeveloper);
                                @endphp
                                @if ($canEditMemberRoles)
                                    <form method="POST" action="{{ route('communities.members.roles.sync', [$community, $member]) }}" class="space-y-2 pt-2 border-t border-hairline/15">
                                        @csrf @method('PUT')
                                        <div class="flex flex-wrap items-center gap-3 text-xs text-ink">
                                            @if (($isCreator || $isDeveloper || ! $badge['is_admin']) && ! $community->isCreator($member))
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
