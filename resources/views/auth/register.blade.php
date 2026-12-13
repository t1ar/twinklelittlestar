<!DOCTYPE html>
<html lang="en" class="auth-night">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Twinkle</title>
    <script>
        document.documentElement.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/register.js'])
</head>
<body class="min-h-[100dvh] w-full bg-canvas text-ink relative overflow-x-hidden antialiased">
    <div id="starField" class="night-stars fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <div class="relative z-10 min-h-[100dvh] max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-12 items-center gap-8 py-6">
        <!-- Left Atmospheric Brand Column -->
        <aside class="hidden md:flex md:col-span-5 lg:col-span-6 flex-col justify-between min-h-[580px] pr-6">
            <div>
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted hover:text-accent transition-colors">
                    <span>←</span>
                    <span>Back to Feed</span>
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
                    Create your star identity, join communities you care about, and take part in thoughtful discussions.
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
                Twinkle Little Star · Midnight Sky
            </p>
        </aside>

        <!-- Right Authentication Card -->
        <main id="registerPanel" class="md:col-span-7 lg:col-span-6 w-full max-w-md mx-auto bg-surface border border-hairline/25 rounded-xl p-6 sm:p-8 shadow-2xl">
            <div class="md:hidden flex items-center justify-between mb-4">
                <a href="{{ route('home') }}" class="text-xs font-medium text-ink-muted hover:text-accent min-h-[44px] inline-flex items-center">
                    ← Back
                </a>
                <span class="logo-twinkle text-2xl text-ink-strong select-none">Twinkle</span>
                <span class="w-10"></span>
            </div>

            <!-- Segmented Mode Toggle -->
            <div class="grid grid-cols-2 gap-1 p-1 rounded-lg bg-surface-alt border border-hairline/20 mb-5 text-xs font-semibold">
                <a href="{{ route('login') }}"
                   class="text-center py-2 rounded-md text-ink-muted hover:text-ink-strong transition-colors">
                    Sign In
                </a>
                <a href="{{ route('register') }}"
                   class="text-center py-2 rounded-md bg-accent text-accent-ink">
                    Create Account
                </a>
            </div>

            <div class="mb-4">
                <h1 class="text-xl font-bold text-ink-strong tracking-tight">Create your account</h1>
                <p class="text-xs text-ink-muted mt-0.5">Join Twinkle in just a few steps.</p>
            </div>

            @if (\App\Support\DevMailbox::isGoogleLoginAvailable())
                <div class="mb-4 space-y-3">
                    <a href="{{ route('auth.google.redirect') }}"
                       class="w-full min-h-[44px] py-2 px-4 rounded-lg bg-surface-alt border border-hairline/30 text-ink-strong text-sm font-medium nav-hover-gold transition-colors flex items-center justify-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.3 14.6 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12s4.3 9.6 9.6 9.6c5.5 0 9.2-3.9 9.2-9.4 0-.6-.1-1.1-.2-1.6H12z"/>
                        </svg>
                        <span>Continue with Google</span>
                        @if (\App\Support\DevMailbox::isGoogleDevSimulatorEnabled())
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-accent/20 text-accent font-mono">Dev</span>
                        @endif
                    </a>

                    <div class="flex items-center gap-3 text-[11px] uppercase tracking-wider text-ink-muted">
                        <span class="h-[1px] flex-1 bg-hairline/20"></span>
                        <span>or</span>
                        <span class="h-[1px] flex-1 bg-hairline/20"></span>
                    </div>
                </div>
            @endif

            <form id="registerForm" action="{{ route('register') }}" method="POST" novalidate class="space-y-3">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-medium text-ink-strong mb-1">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}"
                        class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none transition-colors">
                    <p id="usernameError" data-default-msg="Username belum diisi." class="field-error {{ $errors->has('username') ? 'is-visible' : '' }}">
                        {{ $errors->first('username') ?: 'Username belum diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-ink-strong mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm px-3 py-2 rounded-lg focus:outline-none transition-colors">
                    <p id="emailError" data-default-msg="Email belum diisi atau format tidak valid." class="field-error {{ $errors->has('email') ? 'is-visible' : '' }}">
                        {{ $errors->first('email') ?: 'Email belum diisi atau format tidak valid.' }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-ink-strong mb-1">Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="password" name="password"
                            class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm pl-3 pr-10 py-2 rounded-lg focus:outline-none transition-colors">
                        <button type="button" data-toggle-password="password" aria-label="Toggle password visibility"
                            class="absolute right-2.5 text-ink-muted hover:text-accent focus:outline-none cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    <p id="passwordError" data-default-msg="Password minimal 8 karakter." class="field-error {{ $errors->has('password') ? 'is-visible' : '' }}">
                        {{ $errors->first('password') ?: 'Password minimal 8 karakter.' }}
                    </p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-ink-strong mb-1">Confirm Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="w-full bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-ink-strong text-sm pl-3 pr-10 py-2 rounded-lg focus:outline-none transition-colors">
                        <button type="button" data-toggle-password="password_confirmation" aria-label="Toggle confirm password visibility"
                            class="absolute right-2.5 text-ink-muted hover:text-accent focus:outline-none cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    <p id="confirmError" data-default-msg="Konfirmasi password tidak sama." class="field-error {{ $errors->has('password_confirmation') ? 'is-visible' : '' }}">
                        {{ $errors->first('password_confirmation') ?: 'Konfirmasi password tidak sama.' }}
                    </p>
                </div>

                <div class="pt-0.5">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="terms" name="terms" value="1" {{ old('terms') ? 'checked' : '' }}
                            class="w-4 h-4 rounded bg-surface-alt border-hairline/35 text-accent focus:ring-accent cursor-pointer">
                        <label for="terms" class="text-xs text-ink">
                            I agree to the
                            <button type="button" id="openTncModalBtn"
                                class="text-accent hover:underline font-medium cursor-pointer">
                                Terms and Conditions
                            </button>
                        </label>
                    </div>
                    <p id="termsError" data-default-msg="Centang persetujuan terlebih dahulu." class="field-error {{ $errors->has('terms') ? 'is-visible' : '' }}">
                        {{ $errors->first('terms') ?: 'Centang persetujuan terlebih dahulu.' }}
                    </p>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full min-h-[44px] py-2.5 bg-accent hover:bg-accent-soft text-accent-ink font-bold text-sm rounded-lg btn-glow cursor-pointer">
                        Register
                    </button>
                </div>
            </form>

            <p class="mt-4 text-center text-xs text-ink-muted">
                Already have an account? <a href="{{ route('login') }}" class="text-accent hover:underline font-medium">Log in here</a>
            </p>
        </main>
    </div>

    <!-- Modal Terms and Conditions -->
    <div id="tncModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-canvas/85 px-4 py-5">
        <div class="w-full max-w-2xl max-h-[84vh] flex flex-col bg-surface border border-hairline/35 rounded-xl shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-6 py-3.5 border-b border-hairline/25">
                <h3 class="text-base md:text-lg font-bold text-ink-strong">
                    Terms &amp; Conditions
                </h3>
                <button type="button" id="closeTncModalBtn" aria-label="Close Terms and Conditions"
                    class="text-ink-muted hover:text-accent text-xl leading-none px-2 cursor-pointer">
                    &times;
                </button>
            </div>
            <div class="px-6 py-4 overflow-y-auto space-y-4 text-xs sm:text-sm text-ink leading-relaxed">
                <section>
                    <h4 class="font-semibold text-ink-strong mb-1">1. Acceptance of Terms</h4>
                    <p>
                        Welcome to <span class="logo-twinkle text-ink-strong">Twinkle</span>.
                        By creating an account or accessing our community forum, you agree to be bound by these Terms and Conditions.
                    </p>
                </section>
                <div class="w-full h-[1px] bg-hairline/20"></div>
                <section>
                    <h4 class="font-semibold text-ink-strong mb-1">2. Account &amp; Star Identity</h4>
                    <p>
                        You are responsible for maintaining the confidentiality of your username, email, and password as well as activity under your account.
                    </p>
                </section>
                <div class="w-full h-[1px] bg-hairline/20"></div>
                <section>
                    <h4 class="font-semibold text-ink-strong mb-1">3. Community Conduct &amp; Content</h4>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Respect fellow members in every community and discussion.</li>
                        <li>Do not post spam, hate speech, harassment, or illegal content.</li>
                        <li>Moderators may remove content that violates community guidelines.</li>
                    </ul>
                </section>
            </div>
            <div class="px-6 py-3.5 border-t border-hairline/25 flex items-center justify-end gap-3">
                <button type="button" id="cancelTncModalBtn"
                    class="px-4 py-1.5 rounded-md text-xs font-medium text-ink border border-hairline/25 hover:text-ink-strong transition-colors cursor-pointer">
                    Close
                </button>
                <button type="button" id="agreeTncModalBtn"
                    class="px-5 py-1.5 rounded-md text-xs font-bold bg-accent hover:bg-accent-soft text-accent-ink btn-glow cursor-pointer">
                    I Agree
                </button>
            </div>
        </div>
    </div>
</body>
</html>
