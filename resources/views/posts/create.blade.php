@php
    $isGlobalCreate = $isGlobalCreate ?? false;
    $hasAnyCommunity = $community !== null || ($joinedCommunities ?? collect())->isNotEmpty() || ($otherCommunities ?? collect())->isNotEmpty();
    $backUrl = $community ? route('communities.show', $community) : route('home');
    $backLabel = $community ? '← Back to t/'.$community->name : '← Back to Home';
    $formAction = $isGlobalCreate ? route('posts.store.global') : route('posts.store', $community);

    $remixSeed = $remixSeed ?? null;
    $tierColors = $tierColors ?? \App\Models\TierListTier::COLORS;
    $defaultTiers = $defaultTiers ?? \App\Models\TierListTier::DEFAULT_TIERS;
    $tierlistLimits = $tierlistLimits ?? [
        'minTiers' => 2,
        'maxTiers' => 10,
        'maxItems' => 30,
        'maxImages' => 20,
        'maxUploadKb' => 3072,
    ];

    $oldPollOptions = old('poll_options');
    if (! is_array($oldPollOptions) || count($oldPollOptions) < 2) {
        $oldPollOptions = ['', ''];
    }

    $oldTierPayload = old('tierlist_payload');
    $decodedOldTier = is_string($oldTierPayload) ? json_decode($oldTierPayload, true) : null;

    $initialTierlistTitle = is_array($decodedOldTier)
        ? (string) ($decodedOldTier['title'] ?? '')
        : (string) ($remixSeed['title'] ?? '');
    $initialRemixPostId = is_array($decodedOldTier)
        ? ($decodedOldTier['remixed_from_post_id'] ?? null)
        : ($remixSeed['remixed_from_post_id'] ?? null);
    $initialRemixTitle = (string) ($remixSeed['remixed_from_title'] ?? '');
    $initialTiers = (is_array($decodedOldTier) && ! empty($decodedOldTier['tiers']))
        ? $decodedOldTier['tiers']
        : ($remixSeed['tiers'] ?? collect($defaultTiers)->map(fn ($t, $i) => [
            'client_id' => 'tier_'.($i + 1),
            'label' => $t['label'],
            'color' => $t['color'],
        ])->all());
    $initialItems = (is_array($decodedOldTier) && isset($decodedOldTier['items']) && is_array($decodedOldTier['items']))
        ? collect($decodedOldTier['items'])->map(fn ($it, $i) => [
            'id' => 'item_'.($i + 1),
            'label' => (string) ($it['label'] ?? ''),
            'tier_client_id' => $it['tier_client_id'] ?? null,
            'preview_url' => null,
            'source_item_id' => $it['source_item_id'] ?? null,
        ])->all()
        : ($remixSeed['items'] ?? []);
@endphp

<x-app-layout>
    <div class="py-6 sm:py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6"
         x-data="{
            selectedCommunityId: @js((string) old('community_id', $community?->id ?? '')),
            selectedFlairId: @js((string) old('flair_id', '')),
            communityMetaById: @js($communityMetaById ?? []),
            includePoll: @js((bool) old('include_poll', false)),
            includeTierlist: @js((bool) old('include_tierlist', $remixSeed !== null)),
            get activeMeta() {
                return this.communityMetaById[this.selectedCommunityId] || null;
            },
            get availableFlairs() {
                return this.activeMeta ? (this.activeMeta.flairs || []) : [];
            },
            get activeRules() {
                return this.activeMeta ? (this.activeMeta.rules || []) : [];
            },
            get pollsAllowed() {
                return !this.activeMeta || this.activeMeta.allow_polls !== false;
            },
            get tierlistsAllowed() {
                return !this.activeMeta || this.activeMeta.allow_tierlists !== false;
            },
            onCommunityChange() {
                const valid = this.availableFlairs.some(f => String(f.id) === String(this.selectedFlairId));
                if (!valid) {
                    this.selectedFlairId = '';
                }
                if (!this.pollsAllowed) {
                    this.includePoll = false;
                }
                if (!this.tierlistsAllowed) {
                    this.includeTierlist = false;
                }
            }
         }">
        <div class="space-y-4 min-w-0">
            <div>
                <a href="{{ $backUrl }}" class="text-xs font-medium text-accent hover:underline">
                    {{ $backLabel }}
                </a>
            </div>

            <form method="POST" action="{{ $formAction }}"
                  enctype="multipart/form-data"
                  x-data="postImageComposer({
                      maxFiles: {{ (int) config('images.max_per_post', 4) }},
                      maxBytes: {{ (int) config('images.max_upload_kb', 5120) * 1024 }},
                  })"
                  @paste.window="handleWindowPaste($event)"
                  @submit="handleSubmit($event)"
                  class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-5">
                @csrf

                <div>
                    <h1 class="text-xl font-bold text-ink-strong tracking-tight">Create a Post</h1>
                    <p class="text-xs text-ink-muted mt-0.5">
                        @if ($community && ! $isGlobalCreate)
                            Share a thought, link, or up to {{ config('images.max_per_post') }} images in t/{{ $community->name }}.
                        @else
                            Choose a community and share a thought, link, or up to {{ config('images.max_per_post') }} images.
                        @endif
                    </p>
                </div>

                @if ($isGlobalCreate)
                    <div>
                        <label for="community_id" class="block text-sm font-medium text-ink-strong mb-1">Community</label>
                        @if ($hasAnyCommunity)
                            <select id="community_id" name="community_id" required
                                    x-model="selectedCommunityId"
                                    @change="onCommunityChange()"
                                    class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">
                                <option value="">Select a community...</option>
                                @if (($joinedCommunities ?? collect())->isNotEmpty())
                                    <optgroup label="Your Communities">
                                        @foreach ($joinedCommunities as $opt)
                                            <option value="{{ $opt->id }}" @selected($community?->id === $opt->id)>
                                                t/{{ $opt->name }}{{ $opt->isPrivate() ? ' (Private)' : '' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if (($otherCommunities ?? collect())->isNotEmpty())
                                    <optgroup label="Other Communities">
                                        @foreach ($otherCommunities as $opt)
                                            <option value="{{ $opt->id }}" @selected($community?->id === $opt->id)>
                                                t/{{ $opt->name }}{{ $opt->isPrivate() ? ' (Private)' : '' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            <x-input-error :messages="$errors->get('community_id')" class="mt-2" />
                        @else
                            <div class="rounded-lg bg-surface-alt border border-hairline/25 p-3.5 text-xs text-ink-muted flex items-center justify-between gap-3">
                                <span>No eligible communities available yet.</span>
                                <a href="{{ route('communities.create') }}" class="text-accent font-semibold hover:underline shrink-0">
                                    Create Community
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-lg bg-danger/10 border border-danger/40 p-4 text-sm text-danger">
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5 text-ink">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div x-data="{ titleText: @js((string) old('title', '')) }">
                    <div class="flex items-center justify-between mb-1">
                        <label for="title" class="block text-sm font-medium text-ink-strong">Title</label>
                        <span class="font-mono text-xs text-ink-muted tabular-nums" x-text="titleText.length + ' / 300'">0 / 300</span>
                    </div>
                    <input id="title" name="title" type="text" maxlength="300" x-model="titleText" required autofocus
                           placeholder="An engaging title for your post"
                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>

                <div x-show="availableFlairs.length > 0" style="display: none;" class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="block text-sm font-medium text-ink-strong">Post Flair</span>
                        <span x-show="activeMeta && activeMeta.require_post_flair"
                              class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-accent/15 text-accent border border-accent/35">
                            Required
                        </span>
                    </div>
                    <input type="hidden" name="flair_id" :value="selectedFlairId">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                x-show="!activeMeta || !activeMeta.require_post_flair"
                                @click="selectedFlairId = ''"
                                :class="selectedFlairId === '' ? 'bg-accent text-accent-ink border-accent font-bold' : 'bg-surface-alt text-ink-muted border-hairline/25 nav-hover-gold'"
                                class="px-3 py-1 rounded-full text-xs border transition-colors cursor-pointer">
                            None
                        </button>
                        <template x-for="flair in availableFlairs" :key="flair.id">
                            <button type="button"
                                    @click="selectedFlairId = String(flair.id)"
                                    :class="[flair.badge_classes, String(selectedFlairId) === String(flair.id) ? 'ring-2 ring-accent' : 'opacity-80 hover:opacity-100']"
                                    class="px-3 py-1 rounded-full text-xs font-semibold border transition-all cursor-pointer">
                                <span x-text="flair.name"></span>
                                <span x-show="flair.is_mod_only" class="ml-1 text-[10px] opacity-80">(Mod)</span>
                            </button>
                        </template>
                    </div>
                    <x-input-error :messages="$errors->get('flair_id')" class="mt-1" />
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-ink-strong mb-1">Body (optional if you add a link or images)</label>
                    <textarea id="body" name="body" rows="6" placeholder="Write your thoughts... (paste images with Ctrl+V)"
                              class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm">{{ old('body') }}</textarea>
                    <p x-show="pasteNotice"
                       x-transition.opacity.duration.150ms
                       style="display: none;"
                       :class="pasteNoticeIsError ? 'bg-danger/10 text-danger border-danger/40' : 'bg-accent/15 text-accent border-accent/35'"
                       class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-xs font-medium"
                       x-text="pasteNotice"></p>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>

                <div>
                    <label for="url" class="block text-sm font-medium text-ink-strong mb-1">Link URL (optional)</label>
                    <input id="url" name="url" type="url" value="{{ old('url') }}" placeholder="https://..."
                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('url')" class="mt-2" />
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="images" class="block text-sm font-medium text-ink-strong">
                            Images (optional, max {{ config('images.max_per_post') }} files, {{ (int) (config('images.max_upload_kb') / 1024) }} MB each, JPEG/PNG/WebP)
                        </label>
                        <span class="font-mono text-xs text-ink-muted tabular-nums shrink-0" x-text="items.length + ' / ' + maxFiles"></span>
                    </div>
                    <div @dragover="handleDragOver($event)"
                         @dragleave="handleDragLeave($event)"
                         @drop="handleDrop($event)"
                         :class="isDraggingOver ? 'border-accent bg-accent/10 ring-2 ring-accent/40' : (justHighlighted ? 'border-accent ring-2 ring-accent/40 bg-accent/5' : 'border-hairline/35 bg-surface-alt')"
                         class="rounded-xl border border-dashed p-4 transition-colors space-y-2">
                        <input id="images" name="images[]" type="file" multiple
                               x-ref="fileInput"
                               accept="image/jpeg,image/png,image/webp"
                               :disabled="remainingSlots === 0"
                               @change="pickFiles($event)"
                               class="block w-full text-sm text-ink file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-accent file:text-accent-ink hover:file:bg-accent-soft cursor-pointer disabled:opacity-50" />
                        <p class="text-[11px] text-ink-muted">Drag &amp; drop images here, choose files, or press Ctrl+V anywhere in the form to paste.</p>
                    </div>

                    <p x-show="clientError" x-text="clientError" class="mt-2 text-sm text-danger"></p>
                    <x-input-error :messages="$errors->get('images')" class="mt-2" />
                    @foreach ($errors->get('images.*') as $fileErrors)
                        <x-input-error :messages="$fileErrors" class="mt-1" />
                    @endforeach

                    <div x-show="items.length > 0" style="display: none;" class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <template x-for="item in items" :key="item.id">
                            <div class="relative overflow-hidden rounded-lg border border-hairline/25 bg-surface-alt">
                                <img :src="item.url" :alt="item.name" class="h-28 w-full object-cover" />
                                <button type="button"
                                        @click="removeItem(item.id)"
                                        aria-label="Remove image"
                                        class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-canvas/90 hover:bg-danger text-ink-strong hover:text-white border border-hairline/30 text-xs font-bold flex items-center justify-center cursor-pointer">
                                    ✕
                                </button>
                                <p x-text="item.name" class="px-2 py-1 text-xs text-ink truncate"></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Combinable Interactive Attachments: Poll & Tier List --}}
                <div class="pt-2 border-t border-hairline/15 space-y-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button"
                                @click="if (pollsAllowed) includePoll = !includePoll"
                                :disabled="!pollsAllowed"
                                :class="includePoll && pollsAllowed
                                    ? 'bg-accent text-accent-ink border-accent font-bold'
                                    : 'bg-surface-alt text-ink-strong border-hairline/25 hover:border-accent/50'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border text-xs transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span x-text="includePoll ? 'Remove Poll' : '+ Add Poll'"></span>
                        </button>

                        <button type="button"
                                @click="if (tierlistsAllowed) includeTierlist = !includeTierlist"
                                :disabled="!tierlistsAllowed"
                                :class="includeTierlist && tierlistsAllowed
                                    ? 'bg-accent text-accent-ink border-accent font-bold'
                                    : 'bg-surface-alt text-ink-strong border-hairline/25 hover:border-accent/50'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border text-xs transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                            <span x-text="includeTierlist ? 'Remove Tier List' : '+ Add Tier List'"></span>
                        </button>

                        <span x-show="!pollsAllowed || !tierlistsAllowed" style="display: none;" class="text-[11px] text-ink-muted">
                            <span x-show="!pollsAllowed && !tierlistsAllowed">Polls and tier lists are disabled in this community.</span>
                            <span x-show="!pollsAllowed && tierlistsAllowed">Polls are disabled in this community.</span>
                            <span x-show="pollsAllowed && !tierlistsAllowed">Tier lists are disabled in this community.</span>
                        </span>
                    </div>

                    <input type="hidden" name="include_poll" :value="(includePoll && pollsAllowed) ? '1' : '0'" />
                    <input type="hidden" name="include_tierlist" :value="(includeTierlist && tierlistsAllowed) ? '1' : '0'" />

                    {{-- Poll Builder --}}
                    <div x-show="includePoll && pollsAllowed"
                         style="display: none;"
                         x-data="{
                            options: @js(array_values($oldPollOptions)),
                            duration: @js((string) old('poll_duration', 'none')),
                            addOption() {
                                if (this.options.length < 10) {
                                    this.options.push('');
                                }
                            },
                            removeOption(idx) {
                                if (this.options.length > 2) {
                                    this.options.splice(idx, 1);
                                }
                            }
                         }"
                         class="rounded-xl border border-hairline/25 bg-surface-alt/70 p-4 sm:p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-ink-strong">Poll Settings</h3>
                                <p class="text-xs text-ink-muted">2 to 10 options. Voters can change or retract votes while open.</p>
                            </div>
                        </div>

                        <div>
                            <label for="poll_question" class="block text-xs font-medium text-ink-strong mb-1">Poll Question (optional — defaults to post title)</label>
                            <input id="poll_question" name="poll_question" type="text" maxlength="300"
                                   value="{{ old('poll_question') }}"
                                   placeholder="Ask a specific question..."
                                   class="block w-full bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg text-sm" />
                            <x-input-error :messages="$errors->get('poll_question')" class="mt-1" />
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-ink-strong">Options</span>
                                <span class="font-mono text-[11px] text-ink-muted tabular-nums" x-text="options.length + ' / 10'"></span>
                            </div>
                            <template x-for="(opt, idx) in options" :key="idx">
                                <div class="flex items-center gap-2">
                                    <input type="text"
                                           name="poll_options[]"
                                           maxlength="120"
                                           x-model="options[idx]"
                                           :required="includePoll && pollsAllowed"
                                           :disabled="!(includePoll && pollsAllowed)"
                                           :placeholder="'Option ' + (idx + 1)"
                                           class="block w-full bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg text-sm" />
                                    <button type="button"
                                            x-show="options.length > 2"
                                            @click="removeOption(idx)"
                                            class="px-2.5 py-2 rounded-lg border border-hairline/25 text-xs text-ink-muted hover:text-danger cursor-pointer shrink-0">
                                        Remove
                                    </button>
                                </div>
                            </template>
                            <button type="button"
                                    x-show="options.length < 10"
                                    @click="addOption()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-canvas border border-hairline/25 hover:border-accent/50 text-xs font-semibold text-accent cursor-pointer">
                                + Add Option
                            </button>
                            <x-input-error :messages="$errors->get('poll_options')" class="mt-1" />
                            <x-input-error :messages="$errors->get('poll')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <div>
                                <label class="flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                                    <input type="checkbox" name="poll_allow_multiple" value="1"
                                           @checked(old('poll_allow_multiple'))
                                           class="mt-0.5 rounded bg-canvas border-hairline/35 text-accent focus:ring-accent" />
                                    <span>
                                        <span class="font-semibold text-ink-strong block">Allow multiple choices</span>
                                        <span class="text-ink-muted">Voters can pick more than one option.</span>
                                    </span>
                                </label>
                            </div>

                            <div class="space-y-2">
                                <label for="poll_duration" class="block text-xs font-medium text-ink-strong">Poll Duration</label>
                                <select id="poll_duration" name="poll_duration" x-model="duration"
                                        class="block w-full bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-xs">
                                    <option value="none">No expiry (open until closed)</option>
                                    <option value="1d">1 day</option>
                                    <option value="3d">3 days</option>
                                    <option value="7d">7 days</option>
                                    <option value="custom">Custom date &amp; time</option>
                                </select>
                                <div x-show="duration === 'custom'" style="display: none;">
                                    <input type="hidden" name="poll_timezone" value="{{ old('poll_timezone') }}"
                                           x-init="$el.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''" />
                                    <input type="datetime-local" name="poll_closes_at"
                                           value="{{ old('poll_closes_at') }}"
                                           class="block w-full bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-xs" />
                                    <x-input-error :messages="$errors->get('poll_closes_at')" class="mt-1" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tier List Builder --}}
                    <div x-show="includeTierlist && tierlistsAllowed"
                         style="display: none;"
                         data-tierlist-builder
                         tabindex="-1"
                         @paste="handlePaste($event)"
                         x-data="tierListBuilder({
                            initialTiers: @js($initialTiers),
                            initialItems: @js($initialItems),
                            initialTitle: @js($initialTierlistTitle),
                            remixedFromPostId: @js($initialRemixPostId),
                            remixedFromTitle: @js($initialRemixTitle),
                            colors: @js($tierColors),
                            limits: @js($tierlistLimits),
                         })"
                         class="rounded-xl border border-hairline/25 bg-surface-alt/70 p-4 sm:p-5 space-y-4 focus:outline-none focus:ring-1 focus:ring-accent/40">
                        <input type="hidden"
                               name="tierlist_payload"
                               :value="(includeTierlist && tierlistsAllowed) ? serializedPayload : ''"
                               :disabled="!(includeTierlist && tierlistsAllowed)" />
                        <div x-ref="tierlistFileInputs" class="hidden"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-ink-strong">Tier List Maker</h3>
                                <p class="text-xs text-ink-muted">Drag tiles or tap any item to assign it to a tier. At least 2 items total and 1 ranked item required.</p>
                            </div>
                            <span class="font-mono text-[11px] text-ink-muted tabular-nums"
                                  x-text="tiers.length + ' tiers · ' + items.length + '/' + limits.maxItems + ' items'"></span>
                        </div>

                        <template x-if="remixedFromPostId">
                            <div class="rounded-lg bg-accent/10 border border-accent/30 px-3 py-2 text-xs text-accent flex items-center justify-between gap-2">
                                <span>
                                    Remixing template<span x-show="remixedFromTitle" x-text="': ' + remixedFromTitle"></span> — all items start in Unranked.
                                </span>
                            </div>
                        </template>

                        <div>
                            <label for="tierlist_title" class="block text-xs font-medium text-ink-strong mb-1">Tier List Heading (optional)</label>
                            <input id="tierlist_title" type="text" maxlength="200" x-model="title"
                                   placeholder="e.g. Best Boss Fights Ranked"
                                   class="block w-full bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg text-sm" />
                        </div>

                        {{-- Tier Rows --}}
                        <div class="rounded-lg overflow-hidden border border-hairline/25 divide-y divide-hairline/20 bg-canvas/70">
                            <template x-for="(tier, tIdx) in tiers" :key="tier.client_id">
                                <div class="flex flex-col sm:flex-row items-stretch"
                                     @dragover="onDragOverTier($event, tier.client_id)"
                                     @dragleave="if (dragOverTierId === tier.client_id) dragOverTierId = undefined"
                                     @drop="onDropOnTier($event, tier.client_id)"
                                     :class="dragOverTierId === tier.client_id ? 'ring-2 ring-inset ring-accent bg-accent/5' : ''">
                                    {{-- Tier Label & Controls --}}
                                    <div class="sm:w-32 shrink-0 flex flex-col justify-between p-2 gap-1.5 border-b sm:border-b-0 sm:border-r border-hairline/20"
                                         :class="tierBadgeClasses(tier.color)">
                                        <input type="text"
                                               maxlength="40"
                                               x-model="tier.label"
                                               aria-label="Tier label"
                                               class="w-full bg-black/20 border border-white/25 rounded px-1.5 py-1 text-center text-xs font-bold text-current placeholder-white/70 focus:outline-none focus:ring-1 focus:ring-white" />

                                        <div class="flex items-center justify-center gap-1 relative">
                                            <button type="button"
                                                    @click="colorPickerTierId = (colorPickerTierId === tier.client_id ? null : tier.client_id)"
                                                    title="Change row color"
                                                    class="px-1.5 py-0.5 rounded bg-black/25 hover:bg-black/40 text-[10px] font-semibold cursor-pointer">
                                                Color
                                            </button>
                                            <button type="button"
                                                    @click="moveTier(tIdx, -1)"
                                                    :disabled="tIdx === 0"
                                                    title="Move up"
                                                    class="px-1.5 py-0.5 rounded bg-black/25 hover:bg-black/40 text-[10px] cursor-pointer disabled:opacity-40">↑</button>
                                            <button type="button"
                                                    @click="moveTier(tIdx, 1)"
                                                    :disabled="tIdx === tiers.length - 1"
                                                    title="Move down"
                                                    class="px-1.5 py-0.5 rounded bg-black/25 hover:bg-black/40 text-[10px] cursor-pointer disabled:opacity-40">↓</button>
                                            <button type="button"
                                                    x-show="tiers.length > limits.minTiers"
                                                    @click="removeTier(tier.client_id)"
                                                    title="Delete row"
                                                    class="px-1.5 py-0.5 rounded bg-black/25 hover:bg-rose-700 text-[10px] cursor-pointer">✕</button>

                                            <div x-show="colorPickerTierId === tier.client_id"
                                                 @click.outside="if (colorPickerTierId === tier.client_id) colorPickerTierId = null"
                                                 style="display: none;"
                                                 class="absolute left-0 top-7 z-20 p-2 rounded-lg bg-surface border border-hairline/30 shadow-lg flex flex-wrap gap-1.5 w-36">
                                                <template x-for="c in colors" :key="c">
                                                    <button type="button"
                                                            @click="setTierColor(tier.client_id, c)"
                                                            :class="[tierSwatchClasses(c), tier.color === c ? 'ring-2 ring-white' : '']"
                                                            class="w-5 h-5 rounded-full cursor-pointer"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Tier Items Drop Area --}}
                                    <div class="flex-1 p-2 min-h-[76px] flex flex-wrap items-center gap-2">
                                        <template x-for="item in itemsForTier(tier.client_id)" :key="item.id">
                                            <div draggable="true"
                                                 @dragstart="onDragStart($event, item.id)"
                                                 @dragend="onDragEnd()"
                                                 @dragover.prevent
                                                 @drop="onDropOnItem($event, item.id)"
                                                 @click="selectItem(item.id)"
                                                 :class="selectedItemId === item.id ? 'ring-2 ring-accent' : 'border-hairline/30'"
                                                 class="relative group cursor-grab active:cursor-grabbing rounded-md border bg-surface overflow-hidden shrink-0 select-none">
                                                <template x-if="item.preview_url">
                                                    <div class="w-16 h-16 relative">
                                                        <img :src="item.preview_url" :alt="item.label || 'Tile'" class="w-full h-full object-cover pointer-events-none" />
                                                        <span x-show="item.label" x-text="item.label"
                                                              class="absolute inset-x-0 bottom-0 px-1 py-0.5 bg-canvas/85 text-[10px] font-semibold text-ink-strong text-center truncate"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!item.preview_url">
                                                    <div class="min-w-[64px] max-w-[120px] h-16 px-2 flex items-center justify-center text-center text-xs font-semibold text-ink-strong break-words"
                                                         x-text="item.label"></div>
                                                </template>
                                            </div>
                                        </template>

                                        <span x-show="itemsForTier(tier.client_id).length === 0"
                                              class="text-xs text-ink-muted italic px-2">
                                            Drop items here
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button type="button"
                                    x-show="tiers.length < limits.maxTiers"
                                    @click="addTier()"
                                    class="px-3 py-1.5 rounded-lg bg-canvas border border-hairline/25 hover:border-accent/50 text-xs font-semibold text-accent cursor-pointer">
                                + Add Tier Row
                            </button>
                            <span class="text-[11px] text-ink-muted" x-show="rankedCount === 0">
                                Place at least 1 item in a tier row.
                            </span>
                        </div>

                        {{-- Selected Item Quick-Move & Edit Bar --}}
                        <div x-show="selectedItem"
                             style="display: none;"
                             class="rounded-lg border border-accent/35 bg-accent/10 p-3 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-ink-strong">Selected Item Controls</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="shiftItemInTier(selectedItem.id, -1)"
                                            class="px-2 py-1 rounded bg-canvas border border-hairline/25 text-xs text-ink-strong cursor-pointer">← Left</button>
                                    <button type="button"
                                            @click="shiftItemInTier(selectedItem.id, 1)"
                                            class="px-2 py-1 rounded bg-canvas border border-hairline/25 text-xs text-ink-strong cursor-pointer">Right →</button>
                                    <button type="button"
                                            @click="removeItem(selectedItem.id)"
                                            class="px-2 py-1 rounded bg-danger/15 border border-danger/35 text-xs text-danger font-semibold cursor-pointer">Remove</button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <input type="text"
                                       maxlength="80"
                                       :value="selectedItem ? selectedItem.label : ''"
                                       @input="if (selectedItem) selectedItem.label = $event.target.value"
                                       placeholder="Optional caption / label"
                                       class="flex-1 min-w-[180px] bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg text-xs py-1.5 px-2.5" />
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-ink-muted mr-1">Move to:</span>
                                <template x-for="t in tiers" :key="t.client_id">
                                    <button type="button"
                                            @click="moveItemToTier(selectedItem.id, t.client_id)"
                                            :class="selectedItem && selectedItem.tier_client_id === t.client_id ? 'ring-2 ring-accent' : 'opacity-85 hover:opacity-100'"
                                            class="px-2.5 py-1 rounded text-xs font-bold border cursor-pointer"
                                            x-text="t.label"></button>
                                </template>
                                <button type="button"
                                        @click="moveItemToTier(selectedItem.id, null)"
                                        :class="selectedItem && !selectedItem.tier_client_id ? 'ring-2 ring-accent bg-surface' : 'bg-canvas'"
                                        class="px-2.5 py-1 rounded text-xs font-semibold border border-hairline/30 text-ink-muted cursor-pointer">
                                    Unranked
                                </button>
                            </div>
                        </div>

                        {{-- Unranked Pool + Add Controls --}}
                        <div class="rounded-lg border border-dashed border-hairline/35 bg-canvas/50 p-3 space-y-3"
                             @dragover="onDragOverTier($event, null)"
                             @dragleave="if (dragOverTierId === null) dragOverTierId = undefined"
                             @drop="onDropOnTier($event, null)"
                             :class="dragOverTierId === null ? 'ring-2 ring-accent bg-accent/5' : ''">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-ink-strong">
                                    Unranked Pool (<span x-text="unrankedItems.length"></span>)
                                </span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text"
                                               maxlength="80"
                                               x-model="newTextItem"
                                               @keydown.enter.prevent="addTextItem()"
                                               placeholder="Add text card..."
                                               class="w-36 sm:w-44 bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg text-xs py-1.5 px-2.5" />
                                        <button type="button"
                                                @click="addTextItem()"
                                                class="px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold cursor-pointer">
                                            Add
                                        </button>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface border border-hairline/30 hover:border-accent/50 text-xs font-semibold text-ink-strong cursor-pointer">
                                        <span>+ Image Tiles</span>
                                        <input type="file" multiple accept="image/jpeg,image/png,image/webp"
                                               @change="handleImageFiles($event)"
                                               class="hidden" />
                                    </label>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2 min-h-[64px] items-center">
                                <template x-for="item in unrankedItems" :key="item.id">
                                    <div draggable="true"
                                         @dragstart="onDragStart($event, item.id)"
                                         @dragend="onDragEnd()"
                                         @click="selectItem(item.id)"
                                         :class="selectedItemId === item.id ? 'ring-2 ring-accent' : 'border-hairline/30'"
                                         class="relative cursor-grab active:cursor-grabbing rounded-md border bg-surface overflow-hidden shrink-0 select-none">
                                        <template x-if="item.preview_url">
                                            <div class="w-16 h-16 relative">
                                                <img :src="item.preview_url" :alt="item.label || 'Tile'" class="w-full h-full object-cover pointer-events-none" />
                                                <span x-show="item.label" x-text="item.label"
                                                      class="absolute inset-x-0 bottom-0 px-1 py-0.5 bg-canvas/85 text-[10px] font-semibold text-ink-strong text-center truncate"></span>
                                            </div>
                                        </template>
                                        <template x-if="!item.preview_url">
                                            <div class="min-w-[64px] max-w-[120px] h-16 px-2 flex items-center justify-center text-center text-xs font-semibold text-ink-strong break-words"
                                                 x-text="item.label"></div>
                                        </template>
                                    </div>
                                </template>
                                <span x-show="unrankedItems.length === 0" class="text-xs text-ink-muted italic">
                                    Add text cards or image tiles above, paste images with Ctrl+V while focused here, or drop image files.
                                </span>
                            </div>
                        </div>

                        <p x-show="clientError" x-text="clientError" class="text-xs text-danger font-medium"></p>
                        <x-input-error :messages="$errors->get('tierlist')" class="mt-1" />
                    </div>
                </div>

                <div class="pt-2 border-t border-hairline/15 flex items-center justify-end gap-3">
                    <a href="{{ $backUrl }}"
                       class="px-4 py-2 rounded-lg text-sm font-medium text-ink border border-hairline/25 hover:text-accent nav-hover-gold transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                            @disabled($isGlobalCreate && ! $hasAnyCommunity)
                            class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        Publish Post
                    </button>
                </div>
            </form>
        </div>

        <aside class="lg:sticky lg:top-20 self-start space-y-4">
            <div class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-3">
                @if ($community)
                    <h3 class="font-semibold text-ink-strong">Posting to t/{{ $community->name }}</h3>
                    @if ($community->description)
                        <p class="text-xs text-ink leading-relaxed">{{ $community->description }}</p>
                    @endif
                    @if ($community->require_post_approval)
                        <div class="p-3 rounded-lg bg-accent/10 border border-accent/30 text-xs text-accent">
                            This community uses approve-first moderation. New posts wait in the queue until a moderator approves them.
                        </div>
                    @endif
                @else
                    <h3 class="font-semibold text-ink-strong">Posting Guidelines</h3>
                    <p class="text-xs text-ink leading-relaxed">Select a community from the dropdown to publish your post.</p>
                @endif
                <ol class="text-xs text-ink-muted space-y-1.5 list-decimal list-inside pt-2 border-t border-hairline/15">
                    <li>Use a clear, descriptive title.</li>
                    <li>Include context or source links when helpful.</li>
                    <li>Keep images relevant and respectful.</li>
                </ol>
            </div>
            <div x-show="activeRules.length > 0"
                 style="display: none;"
                 class="panel-elevated rounded-xl p-5 border border-hairline/20 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-semibold text-sm text-ink-strong" x-text="activeMeta ? ('t/' + activeMeta.name + ' Rules') : 'Community Rules'"></h3>
                    <span class="font-mono text-[11px] text-ink-muted tabular-nums" x-text="activeRules.length"></span>
                </div>
                <ol class="divide-y divide-hairline/15">
                    <template x-for="(rule, idx) in activeRules" :key="rule.id">
                        <li class="py-2 first:pt-0 last:pb-0" x-data="{ open: false }">
                            <template x-if="rule.description">
                                <div>
                                    <button type="button"
                                            @click="open = !open"
                                            :aria-expanded="open"
                                            class="w-full flex items-start justify-between gap-2 text-left py-0.5 group cursor-pointer">
                                        <span class="flex items-start gap-2 min-w-0">
                                            <span class="font-mono text-xs text-ink-muted tabular-nums shrink-0 mt-0.5" x-text="(idx + 1) + '.'"></span>
                                            <span class="text-xs font-medium text-ink-strong group-hover:text-accent transition-colors leading-snug" x-text="rule.title"></span>
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-ink-muted group-hover:text-accent shrink-0 mt-0.5 transition-transform duration-150"
                                             :class="open ? 'rotate-180' : ''"
                                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                        </svg>
                                    </button>
                                    <div x-show="open"
                                         x-transition.opacity.duration.150ms
                                         style="display: none;"
                                         class="pl-5 pt-1.5 text-xs text-ink-muted leading-relaxed whitespace-pre-line"
                                         x-text="rule.description"></div>
                                </div>
                            </template>
                            <template x-if="!rule.description">
                                <div class="flex items-start gap-2 py-0.5">
                                    <span class="font-mono text-xs text-ink-muted tabular-nums shrink-0 mt-0.5" x-text="(idx + 1) + '.'"></span>
                                    <span class="text-xs font-medium text-ink-strong leading-snug" x-text="rule.title"></span>
                                </div>
                            </template>
                        </li>
                    </template>
                </ol>
            </div>
        </aside>
    </div>
</x-app-layout>
