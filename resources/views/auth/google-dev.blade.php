<x-guest-layout>
    <div class="space-y-4">
        <div class="text-center">
            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-[#D4B06A]/20 text-[#F0D79A] border border-[#D4B06A]/40">
                Local Dev Mode
            </span>
            <h1 class="text-lg font-bold text-[#FFFFFF] mt-2">Google Sign-In Simulator</h1>
            <p class="text-xs text-[#C7D2E0]/80 mt-1">
                <code>GOOGLE_CLIENT_ID</code> is not set, so you can simulate a Google OAuth login locally.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg bg-red-950/60 border border-red-500/40 p-3 text-xs text-red-200">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('auth.google.dev.submit') }}" class="space-y-3">
            @csrf

            <div>
                <label for="name" class="block text-xs font-medium text-[#F0D79A]">Google Display Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', 'Dev Google User') }}" required
                       class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] text-sm rounded-lg" />
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-[#F0D79A]">Google Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', 'dev.google@example.com') }}" required
                       class="block mt-1 w-full bg-[#060914] border border-[#D4B06A]/35 focus:border-[#F0D79A] focus:ring-[#F0D79A] text-[#FFFFFF] text-sm rounded-lg" />
            </div>

            <label class="flex items-center gap-2 text-xs text-[#C7D2E0] cursor-pointer">
                <input type="checkbox" name="email_verified" value="1" checked
                       class="rounded bg-[#060914] border-[#D4B06A]/45 text-[#D4B06A]" />
                <span>Google email is verified</span>
            </label>

            <button type="submit"
                    class="w-full py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-sm font-bold rounded-lg btn-glow transition-all cursor-pointer">
                Simulate Google Sign-In
            </button>
        </form>
    </div>
</x-guest-layout>
