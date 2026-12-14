<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — twinkle</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <x-theme-init-script />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/reset-password.js'])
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
                    Choose a strong new password to secure your Twinkle account.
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
                <h1 class="text-xl font-bold text-ink-strong tracking-tight">Reset Password</h1>
                <p class="text-xs text-ink-muted mt-1">
                    Choose a new password for your Twinkle account.
                </p>
            </div>

            <form action="{{ route('password.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <label for="email" class="block text-xs font-medium text-ink-strong mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                           class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2.5 rounded-lg focus:outline-none transition-colors">
                    @error('email')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rp_password" class="block text-xs font-medium text-ink-strong mb-1.5">New Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="rp_password" name="password" required autocomplete="new-password"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm pl-3 pr-10 py-2.5 rounded-lg focus:outline-none transition-colors">
                        <button type="button" data-target="rp_password" aria-label="Toggle password visibility"
                                class="toggle-password absolute right-2.5 text-ink-muted hover:text-accent focus:outline-none cursor-pointer">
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
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rp_password_confirmation" class="block text-xs font-medium text-ink-strong mb-1.5">Confirm New Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="rp_password_confirmation" name="password_confirmation" required autocomplete="new-password"
                               class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm pl-3 pr-10 py-2.5 rounded-lg focus:outline-none transition-colors">
                        <button type="button" data-target="rp_password_confirmation" aria-label="Toggle confirm password visibility"
                                class="toggle-password absolute right-2.5 text-ink-muted hover:text-accent focus:outline-none cursor-pointer">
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
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="w-full min-h-[44px] py-2.5 bg-accent hover:bg-accent-soft text-accent-ink font-bold text-sm rounded-lg btn-glow cursor-pointer">
                        Reset Password
                    </button>
                </div>
            </form>
        </main>
    </div>
</body>
</html>
