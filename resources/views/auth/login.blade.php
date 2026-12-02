<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/login.js'])
</head>
<body class="min-h-screen w-full bg-[#142852] flex items-center md:items-stretch justify-center md:justify-start relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] transition-colors duration-200">

    <!-- Background Garis Bintang Jatuh (Hanya muncul di Laptop/Desktop) -->
    <div class="night-stars hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-16 left-[44%] w-1 h-1 bg-[#F0D79A] rounded-full opacity-70 animate-pulse"></div>
        <div class="absolute top-28 right-32 w-1.5 h-1.5 bg-[#F8F6EE] rounded-full opacity-60 animate-pulse"></div>
        <div class="absolute bottom-20 left-[50%] w-1 h-1 bg-[#C7D2E0] rounded-full opacity-50"></div>
        <div class="absolute top-1/2 right-24 w-1 h-1 bg-[#F0D79A] rounded-full opacity-80 animate-pulse"></div>

        <div class="star-lane" style="top: 12%; left: 46%;">
            <div class="shooting-line" style="animation-delay: 0.6s;"></div>
        </div>
        <div class="star-lane" style="top: 20%; left: 90%;">
            <div class="shooting-line" style="animation-delay: 2.1s;"></div>
        </div>
        <div class="star-lane" style="top: 46%; left: 50%;">
            <div class="shooting-line" style="animation-delay: 3.3s;"></div>
        </div>
        <div class="star-lane" style="top: 62%; left: 92%;">
            <div class="shooting-line" style="animation-delay: 1.3s;"></div>
        </div>
    </div>

    <!-- Panel Utama di Sebelah Kiri (Laptop) / Full Screen (HP) -->
    <main id="loginPanel" class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[560px] md:shrink-0 bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] md:shadow-[12px_0_45px_rgba(10,16,38,0.85)] px-6 py-8 md:px-10 md:py-8 flex flex-col justify-start transition-colors duration-200">

        <div class="flex justify-center mb-2.5">
            <img src="{{ asset('img/little_star.png') }}"
                alt="Logo"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                class="h-11 w-auto object-contain">
            <div class="hidden w-11 h-11 bg-[#C7D2E0] text-[#0A1026] font-semibold text-xs items-center justify-center rounded-sm">
                logo
            </div>
        </div>
    </div>

        <!-- Heading -->
        <h1 class="theme-heading text-center text-2xl md:text-3xl font-bold text-[#F8F6EE] text-glow tracking-wide">
            Welcome back !
        </h1>

        <!-- Garis Pemisah Atas -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] my-3.5"></div>

        <!-- Subheading -->
        <h2 class="theme-text-secondary text-center text-base md:text-lg font-semibold text-[#F8F6EE] mb-6">
            Please enter your account
        </h2>

        <!-- Area Form Terkunci Tinggi & Lebarnya -->
        <div class="w-full min-h-[290px] flex flex-col justify-center">
            <form id="loginForm" action="{{ route('login') }}" method="POST" novalidate class="w-full max-w-[360px] mx-auto space-y-2">
                @csrf

                <!-- Email -->
                <div>
                    <label for="login_id" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Username/Email</label>
                    <input type="text" id="login_id" name="login_id" value="{{ old('login_id') }}"
                        class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                    <p id="loginIdError" class="field-error {{ $errors->has('login_id') ? 'is-visible' : '' }}">
                        {{ $errors->first('login_id') ?: 'Username atau email belum diisi atau salah.' }}
                    </p>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1">Password</label>
                    <div class="relative flex items-center">
                        <input type="password" id="password" name="password"
                            class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm pl-3 pr-9 py-1.5 focus:outline-none transition-colors">
                        <button type="button" data-toggle-password="password" aria-label="Toggle password visibility"
                            class="absolute right-2 text-[#C7D2E0] hover:text-[#F0D79A] focus:outline-none cursor-pointer">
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

                    <!-- Forgot Password Link -->
                    <div class="mt-1.5">
                        <a href="{{ url('/forgot-password') }}" class="text-xs text-[#C7D2E0] hover:text-[#F0D79A] transition-colors">
                            Forgot password?
                        </a>
                    </div>
                </div>

                <!-- Tombol Log in -->
                <div class="pt-3 flex justify-center">
                    <button type="submit"
                        class="w-44 py-2.5 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                        Log in
                    </button>
                </div>
            </form>
        </div>

        <!-- Garis Pemisah Bawah -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-6 mb-3.5"></div>

        <!-- Link ke Register -->
        <p class="theme-text-secondary text-center text-xs text-[#C7D2E0]">
            Are you new here? <a href="{{ route('register') }}" class="text-[#5B8DEF] hover:text-[#F0D79A] font-medium transition-colors">Register here</a>
        </p>

    </main>

    <!-- Area Kanan untuk PNG Wajah Orang (Hanya muncul di Laptop/Desktop) -->
    <aside class="hidden md:flex flex-1 items-center justify-center relative z-10 pointer-events-none px-8 py-8">
        <img src="{{ asset('img/kapten.png') }}"
             alt="kapten"
             onerror="this.style.display='none';"
             class="max-h-[82vh] w-auto object-contain person-glow select-none">
    </aside>
</body>
</html>