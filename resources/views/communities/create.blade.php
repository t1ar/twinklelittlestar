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

            <button type="submit"
                    class="px-5 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                Create
            </button>
        </form>
    </div>
</x-app-layout>
