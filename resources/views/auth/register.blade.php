<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Twinkle Little Star</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    @vite(['resources/css/anu.css', 'resources/js/register.js'])
</head>
<body class="min-h-screen w-full bg-[#142852] flex items-center md:items-stretch justify-center md:justify-start relative overflow-x-hidden overflow-y-auto text-[#F8F6EE]">

    <!-- Background Garis Bintang Jatuh (Hanya muncul di Laptop/Desktop) -->
    <div class="hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-12 left-[42%] w-1 h-1 bg-[#F0D79A] rounded-full opacity-70 animate-pulse"></div>
        <div class="absolute top-28 right-28 w-1.5 h-1.5 bg-[#F8F6EE] rounded-full opacity-60 animate-pulse"></div>
        <div class="absolute bottom-24 left-[48%] w-1 h-1 bg-[#C7D2E0] rounded-full opacity-50"></div>
        <div class="absolute top-1/2 right-20 w-1 h-1 bg-[#F0D79A] rounded-full opacity-80 animate-pulse"></div>
        <div class="absolute bottom-32 right-36 w-1 h-1 bg-[#F8F6EE] rounded-full opacity-70"></div>

        <div class="star-lane" style="top: 12%; left: 45%;">
            <div class="shooting-line" style="animation-delay: 0.4s;"></div>
        </div>
        <div class="star-lane" style="top: 18%; left: 88%;">
            <div class="shooting-line" style="animation-delay: 1.9s;"></div>
        </div>
        <div class="star-lane" style="top: 48%; left: 52%;">
            <div class="shooting-line" style="animation-delay: 3.1s;"></div>
        </div>
        <div class="star-lane" style="top: 58%; left: 94%;">
            <div class="shooting-line" style="animation-delay: 1.1s;"></div>
        </div>
        <div class="star-lane" style="top: 8%; left: 72%;">
            <div class="shooting-line" style="animation-delay: 2.6s;"></div>
        </div>
    </div>

    <!-- Panel Utama di Sebelah Kiri (Laptop) / Full Screen (HP) -->
    <main class="relative z-10 w-full min-h-screen md:w-[560px] md:shrink-0 bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] md:shadow-[12px_0_45px_rgba(10,16,38,0.85)] px-6 py-7 md:px-10 md:py-7 flex flex-col justify-start">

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
            Welcome, new star !
        </h1>

        <!-- Garis Pemisah Atas -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] my-3.5"></div>

        <!-- Subheading -->
        <h2 class="text-center text-base md:text-lg font-semibold text-[#F8F6EE] mb-4">
            Please create your account
        </h2>

        <!-- Form Register -->
        <form id="registerForm" action="{{ route('register') }}" method="POST" novalidate class="w-full max-w-[320px] mx-auto space-y-1.5">
            @csrf

            <!-- Username -->
            <div>
                <label for="username" class="block text-xs font-medium text-[#C7D2E0] mb-1">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="usernameError" class="field-error {{ $errors->has('username') ? 'is-visible' : '' }}">
                    {{ $errors->first('username') ?: 'Username belum diisi.' }}
                </p>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-medium text-[#C7D2E0] mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="emailError" class="field-error {{ $errors->has('email') ? 'is-visible' : '' }}">
                    {{ $errors->first('email') ?: 'Email belum diisi atau format tidak valid.' }}
                </p>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-medium text-[#C7D2E0] mb-1">Password</label>
                <input type="password" id="password" name="password"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="passwordError" class="field-error {{ $errors->has('password') ? 'is-visible' : '' }}">
                    {{ $errors->first('password') ?: 'Password minimal 8 karakter.' }}
                </p>
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-[#C7D2E0] mb-1">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                    class="w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                <p id="confirmError" class="field-error {{ $errors->has('password_confirmation') ? 'is-visible' : '' }}">
                    {{ $errors->first('password_confirmation') ?: 'Konfirmasi password tidak sama.' }}
                </p>
            </div>

            <!-- Checkbox Terms & Conditions -->
            <div class="pt-0.5">
                <div class="flex items-center space-x-2">
                    <input type="checkbox" id="terms" name="terms" value="1" {{ old('terms') ? 'checked' : '' }}
                        class="w-3.5 h-3.5 rounded-sm bg-transparent border border-[#C7D2E0] accent-[#D4B06A] cursor-pointer">
                    <label for="terms" class="text-xs text-[#C7D2E0]">
                        I agree to the <a href="#" class="text-[#5B8DEF] hover:text-[#F0D79A] underline transition-colors">Terms and Conditions</a>
                    </label>
                </div>
                <p id="termsError" class="field-error {{ $errors->has('terms') ? 'is-visible' : '' }}">
                    {{ $errors->first('terms') ?: 'Centang persetujuan terlebih dahulu.' }}
                </p>
            </div>

            <!-- Tombol Register -->
            <div class="pt-2 flex justify-center">
                <button type="submit"
                    class="w-40 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                    Register
                </button>
            </div>
        </form>

        <!-- Garis Pemisah Bawah -->
        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-5 mb-3.5"></div>

        <!-- Link ke Login -->
        <p class="text-center text-xs text-[#C7D2E0]">
            You seem familiar... <a href="{{ route('login') }}" class="text-[#5B8DEF] hover:text-[#F0D79A] font-medium transition-colors">Log in here</a>
        </p>

    </main>

    <!-- Area Kanan untuk PNG Wajah Orang (Hanya muncul di Laptop/Desktop) -->
    <aside class="hidden md:flex flex-1 items-center justify-center relative z-10 pointer-events-none px-8 py-8">
        <img src="{{ asset('img/kapten.png') }}"
             alt="kapten"
             onerror="this.style.display='none';"
             class="max-h-[88vh] w-auto object-contain person-glow select-none">
    </aside>

    <script src="{{ asset('js/register.js') }}"></script>
</body>
</html>