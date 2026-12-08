<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">Create a community</h2>
    </x-slot>

    <div class="py-8 max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('communities.store') }}"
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
                <label for="name" class="block text-sm font-medium text-[#F0D79A]">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                       class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-[#F0D79A]">Description</label>
                <textarea id="description" name="description" rows="4"
                          class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div>
                <label for="visibility" class="block text-sm font-medium text-[#F0D79A]">Visibility</label>
                <select id="visibility" name="visibility"
                        class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] rounded-lg shadow-sm">
                    <option value="public" @selected(old('visibility', 'public') === 'public')>
                        Public — visible on homepage &amp; anyone logged in can post/comment
                    </option>
                    <option value="private" @selected(old('visibility') === 'private')>
                        Private — members only (requires join request approval)
                    </option>
                </select>
                <x-input-error :messages="$errors->get('visibility')" class="mt-2" />
            </div>

            <label class="flex items-start gap-2.5 text-sm text-[#C7D2E0] cursor-pointer">
                <input type="checkbox" name="require_post_approval" value="1"
                       @checked(old('require_post_approval'))
                       class="mt-0.5 rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A] focus:ring-[#F0D79A]" />
                <span>
                    <span class="font-medium text-[#FFFFFF]">Require post approval (approve-first)</span>
                    <span class="block text-xs text-[#C7D2E0]/75">
                        Regular members' posts stay pending until an Admin or moderator with approval permission approves them.
                    </span>
                </span>
            </label>

            <button type="submit"
                    class="px-5 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                Create
            </button>
        </form>
    </div>
</x-app-layout>
