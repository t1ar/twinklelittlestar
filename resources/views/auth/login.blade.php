<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script>
        document.documentElement.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/login.js'])
</head>
<body class="min-h-screen w-full bg-[#0A1026] flex items-stretch justify-center md:justify-start relative overflow-x-hidden text-[#F8F6EE]" style="font-family: 'DM Sans', sans-serif;">

    <div id="starField" class="night-stars hidden md:block fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <main id="loginPanel" class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[540px] md:shrink-0 bg-[#142852] md:shadow-[12px_0_40px_rgba(10,16,38,0.75)] px-6 py-6 md:px-10 md:py-7 flex flex-col justify-between">

        <div>
            <div class="flex justify-center pt-1">
                <span class="text-2xl md:text-3xl text-[#F0D79A] text-glow select-none" style="font-family: 'Borel', cursive; line-height: 2.1;">
                    Twinkle
                </span>
            </div>

            <h1 class="text-center text-xl md:text-2xl font-bold text-[#F8F6EE] text-glow tracking-wide -mt-1" style="font-family: 'Lora', serif;">
                Welcome back !
            </h1>

            <div class="w-full h-[1px] bg-[#D4B06A]/70 my-3"></div>

            <h2 class="text-center text-sm md:text-base font-medium text-[#C7D2E0] mb-5">
                Enter your account
            </h2>

            <form id="loginForm" action="{{ route('login') }}" method="POST" novalidate class="w-full max-w-[360px] mx-auto space-y-3">
                @csrf

                <div>
                    <label for="login_id" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Username / Email</label>
                    <input type="text" id="login_id" name="login_id" value="{{ old('login_id', old('email')) }}"
                        class="w-full bg-[#0A1026]/45 border-b border-[#C7D2E0]/55 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 rounded-t-sm focus:outline-none transition-colors">
                    <p id="loginIdError" class="field-error {{ ($errors->has('login_id') || $errors->has('email')) ? 'is-visible' : '' }}">
                        {{ $errors->first('login_id') ?: ($errors->first('email') ?: 'Username atau email belum diisi atau salah.') }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Password</label>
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
                    <p id="loginPassError" class="field-error {{ $errors->has('password') ? 'is-visible' : '' }}">
                        {{ $errors->first('password') ?: 'Password belum diisi.' }}
                    </p>

                    <div class="mt-2">
                        <a href="{{ url('/forgot-password') }}" class="text-xs text-[#C7D2E0] hover:text-[#F0D79A] transition-colors">
                            Forgot password?
                        </a>
                    </div>
                </div>

                <div class="pt-3 flex justify-center">
                    <button type="submit"
                        class="w-44 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                        Log in
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6">
            <div class="w-full h-[1px] bg-[#D4B06A]/70 mb-3"></div>
            <p class="text-center text-xs text-[#C7D2E0]">
                Are you new here? <a href="{{ route('register') }}" class="text-[#F0D79A] hover:underline font-medium transition-colors">Register here</a>
            </p>
        </div>

    </main>

    <aside class="hidden md:flex flex-1 items-center justify-center relative z-[2] pointer-events-none px-8 py-6">
        <img src="{{ asset('img/kapten.png') }}"
             alt="kapten"
             onerror="this.style.display='none';"
             class="max-h-[82vh] w-auto object-contain person-glow select-none">
    </aside>
</body>
</html>