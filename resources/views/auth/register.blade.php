<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <script>
        document.documentElement.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/register.js'])
</head>
<body class="min-h-screen w-full bg-[#0A1026] flex items-stretch justify-center md:justify-start relative overflow-x-hidden text-[#F8F6EE]" style="font-family: 'DM Sans', sans-serif;">

    <div id="starField" class="night-stars hidden md:block fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <main id="registerPanel" class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[540px] md:shrink-0 bg-[#142852] md:shadow-[12px_0_40px_rgba(10,16,38,0.75)] px-6 py-4 md:px-9 md:py-5 flex flex-col justify-between">

        <div>
            <div class="flex justify-center pt-1">
                <span class="text-2xl md:text-3xl text-[#F0D79A] text-glow select-none" style="font-family: 'Borel', cursive; line-height: 2.1;">
                    Twinkle
                </span>
            </div>

            <h1 class="text-center text-xl md:text-2xl font-bold text-[#F8F6EE] text-glow tracking-wide -mt-1" style="font-family: 'Lora', serif;">
                Welcome, new star !
            </h1>

            <div class="w-full h-[1px] bg-[#D4B06A]/70 my-2.5"></div>

            <h2 class="text-center text-sm md:text-base font-medium text-[#C7D2E0] mb-3">
                Please create your account
            </h2>

            <form id="registerForm" action="{{ route('register') }}" method="POST" novalidate class="w-full max-w-[360px] mx-auto space-y-2.5">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-medium text-[#C7D2E0] mb-1">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}"
                        class="w-full bg-[#0A1026]/45 border-b border-[#C7D2E0]/55 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 rounded-t-sm focus:outline-none transition-colors">
                    <p id="usernameError" data-default-msg="Username belum diisi." class="field-error {{ $errors->has('username') ? 'is-visible' : '' }}">
                        {{ $errors->first('username') ?: 'Username belum diisi.' }}
                    </p>
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-[#C7D2E0] mb-1">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        class="w-full bg-[#0A1026]/45 border-b border-[#C7D2E0]/55 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 rounded-t-sm focus:outline-none transition-colors">
                    <p id="emailError" data-default-msg="Email belum diisi atau format tidak valid." class="field-error {{ $errors->has('email') ? 'is-visible' : '' }}">
                        {{ $errors->first('email') ?: 'Email belum diisi atau format tidak valid.' }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-[#C7D2E0] mb-1">Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="password" name="password"
                            class="w-full bg-[#0A1026]/45 border-b border-[#C7D2E0]/55 focus:border-[#F0D79A] text-[#F8F6EE] text-sm pl-3 pr-9 py-1.5 rounded-t-sm focus:outline-none transition-colors">
                        <button type="button" data-toggle-password="password" aria-label="Toggle password visibility"
                            class="absolute right-2.5 text-[#C7D2E0] hover:text-[#F0D79A] focus:outline-none cursor-pointer">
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
                    <label for="password_confirmation" class="block text-xs font-medium text-[#C7D2E0] mb-1">Confirm Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="w-full bg-[#0A1026]/45 border-b border-[#C7D2E0]/55 focus:border-[#F0D79A] text-[#F8F6EE] text-sm pl-3 pr-9 py-1.5 rounded-t-sm focus:outline-none transition-colors">
                        <button type="button" data-toggle-password="password_confirmation" aria-label="Toggle confirm password visibility"
                            class="absolute right-2.5 text-[#C7D2E0] hover:text-[#F0D79A] focus:outline-none cursor-pointer">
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
                            class="w-3.5 h-3.5 rounded-sm bg-[#0A1026]/45 border border-[#C7D2E0]/70 accent-[#D4B06A] cursor-pointer">
                        <label for="terms" class="text-xs text-[#C7D2E0]">
                            I agree to the
                            <button type="button" id="openTncModalBtn"
                                class="text-[#F0D79A] hover:underline font-medium transition-colors cursor-pointer">
                                Terms and Conditions
                            </button>
                        </label>
                    </div>
                    <p id="termsError" data-default-msg="Centang persetujuan terlebih dahulu." class="field-error {{ $errors->has('terms') ? 'is-visible' : '' }}">
                        {{ $errors->first('terms') ?: 'Centang persetujuan terlebih dahulu.' }}
                    </p>
                </div>

                <div class="pt-2 flex justify-center">
                    <button type="submit"
                        class="w-40 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                        Register
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-3">
            <div class="w-full h-[1px] bg-[#D4B06A]/70 mb-2.5"></div>
            <p class="text-center text-xs text-[#C7D2E0]">
                You seem familiar... <a href="{{ route('login') }}" class="text-[#F0D79A] hover:underline font-medium transition-colors">Log in here</a>
            </p>
        </div>

    </main>

    <aside class="hidden md:flex flex-1 items-center justify-center relative z-[2] pointer-events-none px-8 py-6">
        <img src="{{ asset('img/kapten.png') }}"
             alt="kapten"
             onerror="this.style.display='none';"
             class="max-h-[82vh] w-auto object-contain person-glow select-none">
    </aside>

    <!-- tnc-->
    <div id="tncModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#0A1026]/80 px-4 py-5">
        <div class="w-full max-w-2xl max-h-[84vh] flex flex-col bg-[#142852] border border-[#D4B06A]/50 rounded-xl shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-6 py-3.5 border-b border-[#D4B06A]/30">
                <h3 class="text-base md:text-lg font-bold text-[#F8F6EE]" style="font-family: 'Lora', serif;">
                    Terms &amp; Conditions
                </h3>
                <button type="button" id="closeTncModalBtn" aria-label="Tutup Terms and Conditions"
                    class="text-[#C7D2E0] hover:text-[#F0D79A] text-xl leading-none px-2 cursor-pointer">
                    &times;
                </button>
            </div>

            <div class="px-6 py-4 overflow-y-auto space-y-4 text-xs sm:text-sm text-[#C7D2E0] leading-relaxed">
                <section>
                    <h4 class="font-semibold text-[#F8F6EE] mb-1">1. Acceptance of Terms</h4>
                    <p>
                        Welcome to <span class="text-[#F0D79A]" style="font-family: 'Borel', cursive; line-height: 2;">Twinkle</span>.
                        By creating an account or accessing our community forum, you agree to be bound by these Terms and Conditions.
                    </p>
                </section>

                <div class="w-full h-[1px] bg-[#C7D2E0]/15"></div>

                <section>
                    <h4 class="font-semibold text-[#F8F6EE] mb-1">2. Account &amp; Star Identity</h4>
                    <p>
                        You are responsible for maintaining the confidentiality of your username, email, and password as well as activity under your account.
                    </p>
                </section>

                <div class="w-full h-[1px] bg-[#C7D2E0]/15"></div>

                <section>
                    <h4 class="font-semibold text-[#F8F6EE] mb-1">3. Community Conduct &amp; Content</h4>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Respect fellow members in every community and discussion.</li>
                        <li>Do not post spam, hate speech, harassment, or illegal content.</li>
                        <li>Moderators may remove content that violates community guidelines.</li>
                    </ul>
                </section>
            </div>

            <div class="px-6 py-3.5 border-t border-[#D4B06A]/30 flex items-center justify-end gap-3">
                <button type="button" id="cancelTncModalBtn"
                    class="px-4 py-1.5 rounded-md text-xs font-medium text-[#C7D2E0] border border-[#C7D2E0]/35 hover:text-[#F8F6EE] transition-colors cursor-pointer">
                    Close
                </button>
                <button type="button" id="agreeTncModalBtn"
                    class="px-5 py-1.5 rounded-md text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] btn-glow transition-all cursor-pointer">
                    I Agree
                </button>
            </div>
        </div>
    </div>
</body>
</html>