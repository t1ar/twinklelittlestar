<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — twinkle</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <x-theme-init-script />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/forgot-password.js'])
</head>
<body class="min-h-[100dvh] w-full bg-canvas text-ink relative overflow-x-hidden antialiased">
    <div id="starField" class="night-stars fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <div class="relative z-10 min-h-[100dvh] max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-12 items-center gap-8 py-6">
        <!-- Left Atmospheric Brand Column -->
        <aside class="hidden md:flex md:col-span-5 lg:col-span-6 flex-col justify-between min-h-[540px] pr-6">
            <div>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted hover:text-accent transition-colors">
                    <span>←</span>
                    <span>Back to Login</span>
                </a>
            </div>

            <div class="space-y-5">
                <div class="flex items-center gap-3">
                    <svg class="w-8 h-8 text-accent shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2L14.2 9.8L22 12L14.2 14.2L12 22L9.8 14.2L2 12L9.8 9.8Z"/>
                    </svg>
                    <span class="logo-twinkle text-4xl lg:text-5xl text-ink-strong select-none">
                        Twinkle
                    </span>
                </div>
                <p class="text-base text-ink max-w-md leading-relaxed">
                    Recover access to your account safely and get back to your communities.
                </p>

                <div class="pt-4">
                    <svg class="w-56 h-36 text-accent/60" viewBox="0 0 240 150" fill="none" aria-hidden="true">
                        <path d="M24 112 L74 64 L132 82 L184 34 L218 58" stroke="currentColor" stroke-width="1" stroke-dasharray="3 3" opacity="0.55"/>
                        <path d="M74 64 L96 24 L184 34" stroke="currentColor" stroke-width="1" opacity="0.35"/>
                        <circle cx="24" cy="112" r="2.5" fill="currentColor"/>
                        <circle cx="74" cy="64" r="3.5" fill="currentColor"/>
                        <circle cx="96" cy="24" r="2" fill="currentColor"/>
                        <circle cx="132" cy="82" r="2.5" fill="currentColor"/>
                        <circle cx="184" cy="34" r="4" fill="currentColor"/>
                        <circle cx="218" cy="58" r="2" fill="currentColor"/>
                    </svg>
                </div>
            </div>

            <p class="text-xs text-ink-muted">
                made by ©️Kelompok 1 2026. 
            </p>
        </aside>

        <!-- Right Card -->
        <main class="md:col-span-7 lg:col-span-6 w-full max-w-md mx-auto bg-surface border border-hairline/25 rounded-xl p-6 sm:p-8 shadow-2xl">
            <div class="md:hidden flex items-center justify-between mb-5">
                <a href="{{ route('login') }}" class="text-xs font-medium text-ink-muted hover:text-accent min-h-[44px] inline-flex items-center">
                    ← Back
                </a>
                <span class="logo-twinkle text-2xl text-ink-strong select-none">Twinkle</span>
                <span class="w-10"></span>
            </div>

            <div class="mb-5">
                <h1 class="text-xl font-bold text-ink-strong tracking-tight">Forgot Password</h1>
                <p class="text-xs text-ink-muted mt-1 leading-relaxed">
                    Enter your account email and we will send you a secure link to reset your password.
                </p>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-lg bg-accent/15 border border-accent/40 px-4 py-3 text-xs text-accent">
                    {{ session('status') }}
                </div>
            @endif

            @if (\App\Support\DevMailbox::isMailPreviewEnabled())
                <div class="mb-5 rounded-lg bg-surface-alt border border-hairline/30 p-3.5 text-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-accent uppercase tracking-wider text-[10px]">Dev Mode Active</span>
                        <a href="{{ route('dev.mailbox.index') }}" class="text-accent hover:underline font-medium">
                            Open Dev Mailbox &rarr;
                        </a>
                    </div>
                    <p class="text-ink-muted">
                        Emails are captured locally without SMTP.
                    </p>
                    @if (session('dev_reset_url'))
                        <a href="{{ session('dev_reset_url') }}"
                           class="block w-full text-center py-2 px-3 rounded-md bg-accent hover:bg-accent-soft text-accent-ink font-bold transition-colors">
                            Open Reset Link (Dev Mode)
                        </a>
                    @endif
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium text-ink-strong mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="you@example.com"
                           class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong placeholder-ink-muted text-sm px-3 py-2.5 rounded-lg focus:outline-none transition-colors">
                    @error('email')
                        <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="w-full min-h-[44px] py-2.5 bg-accent hover:bg-accent-soft text-accent-ink font-bold text-sm rounded-lg btn-glow cursor-pointer">
                        Send Reset Link
                    </button>
                </div>
            </form>

            <p class="mt-5 text-center text-xs text-ink-muted">
                Remembered your password?
                <a href="{{ route('login') }}" class="text-accent hover:underline font-medium">Log in here</a>
            </p>
        </main>
    </div>
</body>
</html>
