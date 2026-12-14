@php
    $flairOptions = $usableFlairs->map(fn ($f) => [
        'id' => $f->id,
        'name' => $f->name,
        'is_mod_only' => (bool) $f->is_mod_only,
        'badge_classes' => \App\Models\CommunityFlair::badgeClasses($f->color),
    ])->values()->all();

    $initialFlairId = (string) old('flair_id', $post->flair_id ?? '');
    $initialRemovedIds = array_map('intval', (array) old('remove_images', []));
    $requireFlair = (bool) $community->require_post_flair && ! $community->hasAnyModPermission(auth()->user()) && $usableFlairs->isNotEmpty();
@endphp

<x-app-layout>
    <div class="py-6 sm:py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('posts.show', $post) }}" class="text-xs font-medium text-accent hover:underline">
                    ← Back to post
                </a>
                <h1 class="font-bold text-2xl text-ink-strong tracking-tight mt-0.5">
                    Edit Post · <span class="text-accent">t/{{ $community->name }}</span>
                </h1>
            </div>
        </div>

        @if ($willRequireReapproval || $post->isRejected())
            <div class="rounded-xl bg-amber-500/10 border border-amber-400/40 px-4 py-3 text-xs text-ink">
                @if ($post->isRejected())
                    Saving changes will resubmit this post to the moderator approval queue.
                @else
                    This community requires post approval. Saving changes will send your post back to moderators for review.
                @endif
            </div>
        @endif

        <div class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20">
            <form method="POST"
                  action="{{ route('posts.update', $post) }}"
                  enctype="multipart/form-data"
                  x-data="{
                      titleText: @js((string) old('title', $post->title)),
                      selectedFlairId: @js($initialFlairId),
                      flairs: @js($flairOptions),
                      requireFlair: @js($requireFlair),
                      removedIds: @js($initialRemovedIds),
                      existingCount: {{ $post->images->count() }},
                      maxFiles: {{ (int) $maxImages }},
                      maxBytes: {{ (int) config('images.max_upload_kb', 5120) * 1024 }},
                      previews: [],
                      clientError: '',
                      get keptCount() {
                          return Math.max(0, this.existingCount - this.removedIds.length);
                      },
                      get remainingSlots() {
                          return Math.max(0, this.maxFiles - this.keptCount);
                      },
                      toggleRemove(id) {
                          const idx = this.removedIds.indexOf(id);
                          if (idx === -1) {
                              this.removedIds.push(id);
                          } else {
                              this.removedIds.splice(idx, 1);
                          }
                      },
                      clearPreviews() {
                          this.previews.forEach(p => URL.revokeObjectURL(p.url));
                          this.previews = [];
                      },
                      handleFiles(event) {
                          this.clearPreviews();
                          this.clientError = '';
                          const files = Array.from(event.target.files || []);
                          if (files.length > this.remainingSlots) {
                              this.clientError = 'You can only add ' + this.remainingSlots + ' more image(s) (max ' + this.maxFiles + ' total).';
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
                  }"
                  class="space-y-5">
                @csrf
                @method('PATCH')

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
                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>

                @if ($usableFlairs->isNotEmpty())
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="block text-sm font-medium text-ink-strong">Post Flair</span>
                            <span x-show="requireFlair"
                                  class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-accent/15 text-accent border border-accent/35">
                                Required
                            </span>
                        </div>
                        <input type="hidden" name="flair_id" :value="selectedFlairId">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    x-show="!requireFlair"
                                    @click="selectedFlairId = ''"
                                    :class="selectedFlairId === '' ? 'bg-accent text-accent-ink border-accent font-bold' : 'bg-surface-alt text-ink-muted border-hairline/25 nav-hover-gold'"
                                    class="px-3 py-1 rounded-full text-xs border transition-colors cursor-pointer">
                                None
                            </button>
                            <template x-for="flair in flairs" :key="flair.id">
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
                @endif

                <div>
                    <label for="body" class="block text-sm font-medium text-ink-strong mb-1">Body</label>
                    <textarea id="body" name="body" rows="6" placeholder="Write your thoughts..."
                              class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm">{{ old('body', $post->body) }}</textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>

                <div>
                    <label for="url" class="block text-sm font-medium text-ink-strong mb-1">Link URL (optional)</label>
                    <input id="url" name="url" type="url" value="{{ old('url', $post->url) }}" placeholder="https://..."
                           class="block w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted rounded-lg shadow-sm text-sm" />
                    <x-input-error :messages="$errors->get('url')" class="mt-2" />
                </div>

                @if ($post->images->isNotEmpty())
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="block text-sm font-medium text-ink-strong">Current Images</span>
                            <span class="font-mono text-xs text-ink-muted tabular-nums" x-text="keptCount + ' / ' + maxFiles + ' kept'"></span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach ($post->images as $img)
                                <div class="relative rounded-lg overflow-hidden border bg-surface-alt p-1.5 transition-opacity"
                                     :class="removedIds.includes({{ $img->id }}) ? 'border-danger/60 opacity-45' : 'border-hairline/25'">
                                    <img src="{{ $img->thumb_url }}" alt="Post image" class="w-full h-24 object-cover rounded">
                                    <label class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium cursor-pointer"
                                           :class="removedIds.includes({{ $img->id }}) ? 'text-danger' : 'text-ink-muted'">
                                        <input type="checkbox"
                                               name="remove_images[]"
                                               value="{{ $img->id }}"
                                               :checked="removedIds.includes({{ $img->id }})"
                                               @change="toggleRemove({{ $img->id }})"
                                               class="rounded bg-surface border-hairline/35 text-danger focus:ring-danger">
                                        <span x-text="removedIds.includes({{ $img->id }}) ? 'Will remove' : 'Remove'"></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label for="images" class="block text-sm font-medium text-ink-strong">Add New Images (optional)</label>
                        <span class="font-mono text-xs text-ink-muted tabular-nums" x-text="remainingSlots + ' slot(s) available'"></span>
                    </div>
                    <input id="images" name="images[]" type="file" multiple
                           accept="image/jpeg,image/png,image/webp"
                           :disabled="remainingSlots === 0"
                           @change="handleFiles($event)"
                           class="block w-full text-sm text-ink-muted file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border file:border-hairline/25 file:text-xs file:font-semibold file:bg-surface-alt file:text-accent hover:file:bg-accent/10 disabled:opacity-50" />
                    <p x-show="clientError" x-text="clientError" class="text-xs text-danger"></p>
                    <x-input-error :messages="$errors->get('images')" />
                    <x-input-error :messages="$errors->get('images.*')" />

                    <div x-show="previews.length > 0" style="display: none;" class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                        <template x-for="item in previews" :key="item.name">
                            <div class="rounded-lg overflow-hidden border border-hairline/25 bg-surface-alt p-1">
                                <img :src="item.url" :alt="item.name" class="w-full h-24 object-cover rounded">
                                <p class="text-[11px] text-ink-muted truncate mt-1 px-1" x-text="item.name"></p>
                            </div>
                        </template>
                    </div>
                </div>

                @if ($post->poll || $post->tierList)
                    <div class="rounded-lg bg-surface-alt border border-hairline/20 px-4 py-3 text-xs text-ink-muted">
                        @if ($post->poll && $post->tierList)
                            Attached polls and tier lists cannot be edited after posting so existing votes and remixes remain intact.
                        @elseif ($post->poll)
                            The attached poll cannot be edited after posting so existing votes remain intact.
                        @else
                            The attached tier list cannot be edited after posting so existing remixes remain intact.
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <a href="{{ route('posts.show', $post) }}"
                       class="px-4 py-2 rounded-lg text-xs font-medium bg-surface-alt border border-hairline/25 text-ink nav-hover-gold transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
