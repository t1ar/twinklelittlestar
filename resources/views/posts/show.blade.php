<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('communities.show', $post->community) }}"
           class="text-sm font-medium text-[#F0D79A] hover:underline">
            t/{{ $post->community->name }}
        </a>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        <article class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/15">
            <h1 class="text-2xl font-bold text-[#FFFFFF]">{{ $post->title }}</h1>
            <p class="text-xs text-[#C7D2E0]/75 mt-1">
                by {{ $post->user->name }} · {{ $post->created_at->diffForHumans() }}
            </p>

            @if ($post->url)
                <a href="{{ $post->url }}" target="_blank" rel="noopener noreferrer"
                   class="block mt-4 text-[#F0D79A] hover:underline break-all">
                    {{ $post->url }}
                </a>
            @endif

            @if ($post->body)
                <div class="mt-4 text-[#C7D2E0] whitespace-pre-line leading-relaxed">{{ $post->body }}</div>
            @endif

            @if ($post->images->isNotEmpty())
                @if ($post->images->count() === 1)
                    @php($image = $post->images->first())
                    <div class="mt-4">
                        <a href="{{ $image->url }}" target="_blank" rel="noopener noreferrer" class="block">
                            <img src="{{ $image->url }}"
                                 alt="{{ $post->title }}"
                                 width="{{ $image->width }}"
                                 height="{{ $image->height }}"
                                 loading="lazy"
                                 class="w-full h-auto rounded-lg object-contain bg-[#060914] border border-[#D4B06A]/20" />
                        </a>
                    </div>
                @else
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($post->images as $image)
                            <a href="{{ $image->url }}" target="_blank" rel="noopener noreferrer"
                               class="block overflow-hidden rounded-lg bg-[#060914] border border-[#D4B06A]/20">
                                <img src="{{ $image->url }}"
                                     alt="{{ $post->title }}"
                                     width="{{ $image->width }}"
                                     height="{{ $image->height }}"
                                     loading="lazy"
                                     class="w-full h-64 object-cover" />
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif

            @auth
                @if (auth()->id() === $post->user_id)
                    <form method="POST" action="{{ route('posts.destroy', $post) }}"
                          class="mt-6" onsubmit="return confirm('Delete this post?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-400 hover:underline cursor-pointer">Delete</button>
                    </form>
                @endif
            @endauth
        </article>

        <section class="panel-elevated p-6 rounded-xl border border-[#D4B06A]/15">
            <h2 class="font-semibold text-lg text-[#FFFFFF] mb-3">
                {{ $byParent->flatten()->count() }} comments
            </h2>

            @auth
                <form method="POST" action="{{ route('comments.store', $post) }}" class="space-y-2.5">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Write a comment..."
                              class="w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] placeholder-[#C7D2E0]/55 rounded-lg shadow-sm">{{ old('body') }}</textarea>
                    <x-input-error :messages="$errors->get('body')" />
                    <button type="submit"
                            class="px-4 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                        Comment
                    </button>
                </form>
            @else
                <p class="text-sm text-[#C7D2E0]/80">
                    <a href="{{ route('login') }}" class="text-[#F0D79A] underline">Log in</a> to comment.
                </p>
            @endauth

            @foreach ($byParent->get(null, []) as $comment)
                @include('comments._comment', ['comment' => $comment])
            @endforeach
        </section>
    </div>
</x-app-layout>
