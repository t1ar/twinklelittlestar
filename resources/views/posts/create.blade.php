<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">
            New post in t/{{ $community->name }}
        </h2>
    </x-slot>

    <div class="py-8 max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('posts.store', $community) }}"
              enctype="multipart/form-data"
              class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/20 space-y-4">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg bg-red-950/60 border border-red-500/40 p-4 text-sm text-red-200">
                    <p class="font-semibold text-red-100">Please fix the following errors:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="title" class="block text-sm font-medium text-[#F0D79A]">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" required autofocus
                       class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm" />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div>
                <label for="body" class="block text-sm font-medium text-[#F0D79A]">Text (optional if you add a link or images)</label>
                <textarea id="body" name="body" rows="6"
                          class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" class="mt-2" />
            </div>

            <div>
                <label for="url" class="block text-sm font-medium text-[#F0D79A]">Link (optional)</label>
                <input id="url" name="url" type="url" value="{{ old('url') }}"
                       class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm" />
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
                <label for="images" class="block text-sm font-medium text-[#F0D79A]">
                    Images (optional, max {{ config('images.max_per_post') }} files, {{ (int) (config('images.max_upload_kb') / 1024) }} MB each, JPEG/PNG/WebP)
                </label>
                <input id="images" name="images[]" type="file" multiple
                       accept="image/jpeg,image/png,image/webp"
                       @change="handleFiles($event)"
                       class="block mt-1.5 w-full text-sm text-[#C7D2E0] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-[#D4B06A] file:text-[#764E00] hover:file:bg-[#F0D79A] cursor-pointer" />

                <p x-show="clientError" x-text="clientError" class="mt-2 text-sm text-red-400"></p>
                <x-input-error :messages="$errors->get('images')" class="mt-2" />
                @foreach ($errors->get('images.*') as $fileErrors)
                    <x-input-error :messages="$fileErrors" class="mt-1" />
                @endforeach

                <div x-show="previews.length > 0" class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <template x-for="item in previews" :key="item.url">
                        <div class="relative overflow-hidden rounded-lg border border-[#D4B06A]/30 bg-[#060914]">
                            <img :src="item.url" :alt="item.name" class="h-28 w-full object-cover" />
                            <p x-text="item.name" class="px-2 py-1 text-xs text-[#C7D2E0] truncate"></p>
                        </div>
                    </template>
                </div>
            </div>

            <button type="submit"
                    class="px-5 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                Post
            </button>
        </form>
    </div>
</x-app-layout>
