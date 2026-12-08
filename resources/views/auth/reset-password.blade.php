<!DOCTYPE html>
<html lang="en" class="auth-night">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Twinkle</title>
    <script>
        document.documentElement.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/reset-password.js'])
</head>
<body class="min-h-screen w-full bg-[#060914] flex items-stretch justify-center md:justify-start relative overflow-x-hidden text-[#C7D2E0]">
    <div id="starField" class="night-stars hidden md:block fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <main class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[540px] md:shrink-0 bg-[#0A0D19] border-r border-[#D4B06A]/20 md:shadow-[12px_0_40px_rgba(6,9,20,0.85)] px-6 py-6 md:px-10 md:py-7 flex flex-col justify-between">
        <div>
            <div class="flex justify-center pt-2">
                <a href="{{ route('home') }}" class="logo-twinkle text-3xl md:text-4xl text-[#FFFFFF] text-glow select-none">
                    Twinkle
                </a>
            </div>

            <h1 class="text-center text-xl md:text-2xl font-bold text-[#FFFFFF] text-glow tracking-wide mt-2" style="font-family: 'Lora', serif;">
                Reset Password
            </h1>

            <p class="text-center text-xs md:text-sm text-[#C7D2E0]/85 mt-2 mb-5">
                Choose a new password for your Twinkle account.
            </p>

            <form action="{{ route('password.store') }}" method="POST" class="w-full max-w-[360px] mx-auto space-y-3.5">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <label for="email" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                           class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-2 rounded-t-sm focus:outline-none transition-colors">
                    @error('email')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rp_password" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">New Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="rp_password" name="password" required autocomplete="new-password"
                               class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm pl-3 pr-9 py-2 rounded-t-sm focus:outline-none transition-colors">
                        <button type="button" data-target="rp_password" aria-label="Toggle password visibility"
                                class="toggle-password absolute right-2.5 text-[#C7D2E0] hover:text-[#F0D79A] focus:outline-none cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rp_password_confirmation" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Confirm New Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="rp_password_confirmation" name="password_confirmation" required autocomplete="new-password"
                               class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm pl-3 pr-9 py-2 rounded-t-sm focus:outline-none transition-colors">
                        <button type="button" data-target="rp_password_confirmation" aria-label="Toggle confirm password visibility"
                                class="toggle-password absolute right-2.5 text-[#C7D2E0] hover:text-[#F0D79A] focus:outline-none cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-3 flex justify-center">
                    <button type="submit"
                            class="w-52 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6">
            <p class="text-center text-xs text-[#C7D2E0]">
                <a href="{{ route('login') }}" class="text-[#D4B06A] hover:text-[#F0D79A] hover:underline font-medium transition-colors">&larr; Back to Login</a>
            </p>
        </div>
    </main>

    <aside class="hidden md:flex flex-1 items-center justify-center relative z-[2] pointer-events-none px-8 py-6">
        <img src="{{ asset('img/kapten.png') }}"
             alt="kapten"
             onerror="this.style.display='none';"
             class="max-h-[68vh] w-auto object-contain person-glow kapten-spin select-none">
    </aside>
</body>
</html>
