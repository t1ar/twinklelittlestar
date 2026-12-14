<x-app-layout active="communities">
    <div class="py-6 sm:py-8 max-w-xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <div>
            <a href="{{ route('communities.index') }}" class="text-xs font-medium text-accent hover:underline">
                ← Back to Communities
            </a>
            <h1 class="font-bold text-2xl text-ink-strong tracking-tight mt-1">Create a community</h1>
        </div>

        <form method="POST" action="{{ route('communities.store') }}" enctype="multipart/form-data"
              class="panel-elevated p-5 sm:p-6 rounded-xl border border-hairline/20 space-y-4">
            @csrf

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

            <div x-data="{ name: @js((string) old('name', '')) }">
                <label for="name" class="block text-sm font-medium text-ink-strong">Name</label>
                <div class="mt-1 flex items-center rounded-lg bg-surface-alt border border-hairline/25 focus-within:border-accent focus-within:ring-1 focus-within:ring-accent shadow-sm overflow-hidden">
                    <span class="pl-3 pr-1 text-sm font-mono text-ink-muted select-none">t/</span>
                    <input id="name" name="name" type="text" x-model="name"
                           value="{{ old('name') }}" required autofocus minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9][A-Za-z0-9_]*"
                           title="Start with a letter or number; letters, numbers, and underscores only (no spaces), e.g. ComName"
                           placeholder="ComName"
                           autocomplete="off"
                           class="block w-full bg-transparent border-0 focus:ring-0 text-ink-strong placeholder-ink-muted text-sm pl-0 pr-3 py-2" />
                </div>
                <p class="text-[11px] text-ink-muted mt-1">
                    No spaces — letters, numbers, and underscores only (e.g. <span class="font-mono text-ink-strong">ComName</span>).
                    URL: <span class="font-mono text-accent">/t/<span x-text="name || 'ComName'">{{ old('name') ?: 'ComName' }}</span></span>
                </p>
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-ink-strong">Description</label>
                <textarea id="description" name="description" rows="4"
                          class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div>
                <label for="visibility" class="block text-sm font-medium text-ink-strong">Visibility</label>
                <select id="visibility" name="visibility"
                        class="block mt-1 w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong rounded-lg shadow-sm text-sm">
                    <option value="public" @selected(old('visibility', 'public') === 'public')>
                        Public — visible on homepage &amp; anyone logged in can post/comment
                    </option>
                    <option value="private" @selected(old('visibility') === 'private')>
                        Private — members only (requires join request approval)
                    </option>
                </select>
                <x-input-error :messages="$errors->get('visibility')" class="mt-2" />
            </div>

            <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
                <input type="checkbox" name="require_post_approval" value="1"
                       @checked(old('require_post_approval'))
                       class="mt-0.5 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent" />
                <span>
                    <span class="font-medium text-ink-strong">Require post approval (approve-first)</span>
                    <span class="block text-xs text-ink-muted">
                        Regular members' posts stay pending until an Admin or moderator with approval permission approves them.
                    </span>
                </span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="avatar" class="block text-sm font-medium text-ink-strong">Avatar (optional)</label>
                    <input id="avatar" name="avatar" type="file" data-crop-kind="community-avatar" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                    <p class="text-[11px] text-ink-muted mt-1">Optimal: 256×256 px (1:1) · Max 2 MB</p>
                    <div data-crop-preview-for="avatar" class="hidden mt-2 flex items-center gap-2.5 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <img src="" alt="Cropped avatar preview" class="w-10 h-10 rounded-lg object-cover border border-accent/35">
                        <span data-crop-meta class="font-mono text-[11px] text-accent"></span>
                    </div>
                    <x-input-error :messages="$errors->get('avatar')" class="mt-1" />
                </div>

                <div>
                    <label for="banner" class="block text-sm font-medium text-ink-strong">Banner (optional)</label>
                    <input id="banner" name="banner" type="file" data-crop-kind="banner" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-xs text-ink-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border file:border-hairline/25 file:bg-surface-alt file:text-accent file:font-semibold" />
                    <p class="text-[11px] text-ink-muted mt-1">Optimal: 1200×300 px (4:1) · Max 2 MB</p>
                    <div data-crop-preview-for="banner" class="hidden mt-2 space-y-1 p-2 rounded-lg bg-surface-alt border border-hairline/20">
                        <img src="" alt="Cropped banner preview" class="w-full h-14 rounded object-cover border border-accent/35">
                        <span data-crop-meta class="block font-mono text-[11px] text-accent"></span>
                    </div>
                    <x-input-error :messages="$errors->get('banner')" class="mt-1" />
                </div>
            </div>

            <div class="pt-2 border-t border-hairline/15 flex justify-end gap-3">
                <a href="{{ route('communities.index') }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium text-ink border border-hairline/25 nav-hover-gold transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2 bg-accent hover:bg-accent-soft text-accent-ink text-sm font-bold rounded-lg btn-glow cursor-pointer">
                    Create
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
