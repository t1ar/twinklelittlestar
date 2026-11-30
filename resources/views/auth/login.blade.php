<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Twinkle Little Star</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    @vite(['resources/css/anu.css', 'resources/js/login.js'])
</head>
<body class="min-h-screen w-full bg-[#142852] flex items-center md:items-stretch justify-center md:justify-start relative overflow-x-hidden overflow-y-auto text-[#F8F6EE]">

    <!-- Background Garis Bintang Jatuh (Hanya muncul di Laptop/Desktop) -->
    <div class="hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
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
    <main class="relative z-10 w-full min-h-screen md:w-[560px] md:shrink-0 bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] md:shadow-[12px_0_45px_rgba(10,16,38,0.85)] px-6 py-8 md:px-10 md:py-8 flex flex-col justify-start">

        <div class="flex justify-center mb-2.5">
            <img src="{{ asset('img/little_star.png') }}"
                alt="Logo"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                class="h-11 w-auto object-contain">
            <div class="hidden w-11 h-11 bg-[#C7D2E0] text-[#0A1026] font-semibold text-xs items-center justify-center rounded-sm">
                logo
            </div>
        </div>

        <!-- Heading -->
        <h1 class="text-center text-2xl md:text-3xl font-bold text-[#F8F6EE] text-glow tracking-wide">
            Welcome back !
        </h1>

        <!-- Garis Pemisah Atas -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] my-3.5"></div>

        <!-- Subheading -->
        <h2 class="text-center text-base md:text-lg font-semibold text-[#F8F6EE] mb-6">
            Please enter your account
        </h2>

        <!-- Form Login -->
        <form id="loginForm" action="{{ route('login') }}" method="POST" novalidate class="w-full max-w-[320px] mx-auto space-y-2">
            @csrf

            <!-- Username/Email -->
            <div>
                <label for="login_id" class="block text-xs font-medium text-[#C7D2E0] mb-1">Username/Email</label>
                <input type="text" id="login_id" name="login_id" value="{{ old('login_id') }}"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="loginIdError" class="field-error {{ $errors->has('login_id') ? 'is-visible' : '' }}">
                    {{ $errors->first('login_id') ?: 'Username atau email belum diisi.' }}
                </p>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-medium text-[#C7D2E0] mb-1">Password</label>
                <input type="password" id="password" name="password"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="loginPassError" class="field-error {{ $errors->has('password') ? 'is-visible' : '' }}">
                    {{ $errors->first('password') ?: 'Password belum diisi.' }}
                </p>

                <!-- Forgot Password Link -->
                <div class="mt-1.5">
                    <a href="/forgot-password" class="text-xs text-[#C7D2E0] hover:text-[#F0D79A] transition-colors">
                        Forgot password?
                    </a>
                </div>
            </div>

            <!-- Tombol Log in -->
            <div class="pt-3 flex justify-center">
                <button type="submit"
                    class="w-40 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                    Log in
                </button>
            </div>
        </form>

        <!-- Garis Pemisah Bawah -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-6 mb-3.5"></div>

        <!-- Link ke Register -->
        <p class="text-center text-xs text-[#C7D2E0]">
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

    <script src="{{ asset('js/login.js') }}"></script>
</body>
</html>