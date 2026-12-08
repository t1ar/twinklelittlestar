<!DOCTYPE html>
<html lang="en" class="auth-night">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Twinkle</title>
    <script>
        document.documentElement.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/forgot-password.js'])
</head>
<body class="min-h-screen w-full bg-[#060914] flex items-stretch justify-center md:justify-start relative overflow-x-hidden text-[#C7D2E0]">
    <div id="starField" class="night-stars hidden md:block fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <main class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[540px] md:shrink-0 bg-[#0A0D19] border-r border-[#D4B06A]/20 md:shadow-[12px_0_40px_rgba(6,9,20,0.85)] px-6 py-6 md:px-10 md:py-7 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <a href="{{ route('login') }}"
                   class="text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] border border-[#D4B06A]/35 px-3 py-1.5 rounded-md nav-hover-gold transition-colors">
                    &larr; Back to Login
                </a>
                <a href="{{ route('home') }}" class="logo-twinkle text-2xl text-[#FFFFFF] text-glow select-none">
                    Twinkle
                </a>
                <div class="w-20"></div>
            </div>

            <h1 class="text-center text-xl md:text-2xl font-bold text-[#FFFFFF] text-glow tracking-wide mt-4" style="font-family: 'Lora', serif;">
                Forgot Password
            </h1>

            <p class="text-center text-xs md:text-sm text-[#C7D2E0]/85 mt-2 mb-6 max-w-[360px] mx-auto">
                Enter your account email and we will send you a secure link to reset your password.
            </p>

            @if (session('status'))
                <div class="w-full max-w-[360px] mx-auto mb-4 rounded-lg bg-[#D4B06A]/15 border border-[#D4B06A]/45 px-4 py-3 text-xs text-[#F0D79A]">
                    {{ session('status') }}
                </div>
            @endif

            @if (\App\Support\DevMailbox::isMailPreviewEnabled())
                <div class="w-full max-w-[360px] mx-auto mb-5 rounded-lg bg-[#060914] border border-[#D4B06A]/40 p-3.5 text-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-[#F0D79A] uppercase tracking-wider text-[10px]">Dev Mode Active</span>
                        <a href="{{ route('dev.mailbox.index') }}" class="text-[#F0D79A] hover:underline font-medium">
                            Open Dev Mailbox &rarr;
                        </a>
                    </div>
                    <p class="text-[#C7D2E0]/80">
                        Emails are captured locally without SMTP.
                    </p>
                    @if (session('dev_reset_url'))
                        <a href="{{ session('dev_reset_url') }}"
                           class="block w-full text-center py-2 px-3 rounded-md bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] font-bold transition-colors">
                            Open Reset Link (Dev Mode)
                        </a>
                    @endif
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="w-full max-w-[360px] mx-auto space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="you@example.com"
                           class="w-full bg-[#060914] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-2 rounded-t-sm focus:outline-none transition-colors">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex justify-center">
                    <button type="submit"
                            class="w-52 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                        Send Reset Link
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6">
            <p class="text-center text-xs text-[#C7D2E0]">
                Remembered your password?
                <a href="{{ route('login') }}" class="text-[#D4B06A] hover:text-[#F0D79A] hover:underline font-medium transition-colors">Log in here</a>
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
