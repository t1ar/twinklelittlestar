@php
    $isGlobalCreate = $isGlobalCreate ?? false;
    $hasAnyCommunity = $community !== null || ($joinedCommunities ?? collect())->isNotEmpty() || ($otherCommunities ?? collect())->isNotEmpty();
    $backUrl = $community ? route('communities.show', $community) : route('home');
    $backLabel = $community ? '← Back to t/'.$community->name : '← Back to Home';
    $formAction = $isGlobalCreate ? route('posts.store.global') : route('posts.store', $community);
@endphp

<x-app-layout>
    <div class="py-6 sm:py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6"
         x-data="{
            selectedCommunityId: @js((string) old('community_id', $community?->id ?? '')),
            selectedFlairId: @js((string) old('flair_id', '')),
            communityMetaById: @js($communityMetaById ?? []),
            get activeMeta() {
                return this.communityMetaById[this.selectedCommunityId] || null;
            },
            get availableFlairs() {
                return this.activeMeta ? (this.activeMeta.flairs || []) : [];
            },
            get activeRules() {
                return this.activeMeta ? (this.activeMeta.rules || []) : [];
            },
            onCommunityChange() {
                const valid = this.availableFlairs.some(f => String(f.id) === String(this.selectedFlairId));
                if (!valid) {
                    this.selectedFlairId = '';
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
                  x-data="{ titleText: @js((string) old('title', '')) }"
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

                <div>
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
                    <textarea id="body" name="body" rows="6" placeholder="Write your thoughts..."
                              class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm">{{ old('body') }}</textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>

                <div>
                    <label for="url" class="block text-sm font-medium text-ink-strong mb-1">Link URL (optional)</label>
                    <input id="url" name="url" type="url" value="{{ old('url') }}" placeholder="https://..."
                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('url')" class="mt-2" />
                </div>

                <div x-data="{
                    maxFiles: {{ (int) config('images.max_per_post', 4) }},
                    maxBytes: {{ (int) config('images.max_upload_kb', 5120) * 1024 }},
                    previews: [],
                    clientError: '',
                    clearPreviews() {
                        this.previews.forEach(p => URL.revokeObjectURL(p.url));
                        this.previews = [];
                    },
                    handleFiles(event) {
                        this.clearPreviews();
                        this.clientError = '';
                        const files = Array.from(event.target.files || []);
                        if (files.length > this.maxFiles) {
                            this.clientError = 'You can upload at most ' + this.maxFiles + ' images per post.';
                            event.target.value = '';
                            return;
                        }
                        const maxMb = Math.round(this.maxBytes / 1024 / 1024);
                        for (const file of files) {
                            if (file.size > this.maxBytes) {
                                this.clientError = file.name + ' exceeds the ' + maxMb + ' MB limit.';
                                event.target.value = '';
                                this.clearPreviews();
                                return;
                            }
                            this.previews.push({
                                name: file.name,
                                url: URL.createObjectURL(file),
                            });
                        }
                    }
                }">
                    <label for="images" class="block text-sm font-medium text-ink-strong mb-1.5">
                        Images (optional, max {{ config('images.max_per_post') }} files, {{ (int) (config('images.max_upload_kb') / 1024) }} MB each, JPEG/PNG/WebP)
                    </label>
                    <div class="rounded-xl border border-dashed border-hairline/35 bg-surface-alt p-4">
                        <input id="images" name="images[]" type="file" multiple
                               accept="image/jpeg,image/png,image/webp"
                               @change="handleFiles($event)"
                               class="block w-full text-sm text-ink file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-accent file:text-accent-ink hover:file:bg-accent-soft cursor-pointer" />
                    </div>

                    <p x-show="clientError" x-text="clientError" class="mt-2 text-sm text-danger"></p>
                    <x-input-error :messages="$errors->get('images')" class="mt-2" />
                    @foreach ($errors->get('images.*') as $fileErrors)
                        <x-input-error :messages="$fileErrors" class="mt-1" />
                    @endforeach

                    <div x-show="previews.length > 0" class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <template x-for="item in previews" :key="item.url">
                            <div class="relative overflow-hidden rounded-lg border border-hairline/25 bg-surface-alt">
                                <img :src="item.url" :alt="item.name" class="h-28 w-full object-cover" />
                                <p x-text="item.name" class="px-2 py-1 text-xs text-ink truncate"></p>
                            </div>
                        </template>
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
