<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
     @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/reset-password.js'])
</head>
<body class="min-h-screen w-full bg-[#142852] flex items-center md:items-stretch justify-center md:justify-start relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] transition-colors duration-200">

    <div class="night-stars hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-16 left-[46%] w-1 h-1 bg-[#F0D79A] rounded-full opacity-70 animate-pulse"></div>
        <div class="absolute top-28 right-32 w-1.5 h-1.5 bg-[#F8F6EE] rounded-full opacity-60 animate-pulse"></div>
        <div class="absolute bottom-20 left-[52%] w-1 h-1 bg-[#C7D2E0] rounded-full opacity-50"></div>
        <div class="star-lane" style="top: 14%; left: 50%;">
            <div class="shooting-line" style="animation-delay: 0.6s;"></div>
        </div>
        <div class="star-lane" style="top: 52%; left: 90%;">
            <div class="shooting-line" style="animation-delay: 1.8s;"></div>
        </div>
    </div>

    <main id="resetpwPanel" class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[560px] md:shrink-0 bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] md:shadow-[12px_0_45px_rgba(10,16,38,0.85)] px-6 py-7 md:px-10 md:py-8 flex flex-col justify-start transition-colors duration-200">
        <div class="flex items-center justify-between mb-3">
            <button type="button" id="backBtn"
                class="theme-btn-outline text-xs md:text-sm font-medium text-[#C7D2E0] hover:text-[#F0D79A] border border-[#C7D2E0]/35 px-3.5 py-1.5 rounded-md transition-colors cursor-pointer">
                &larr; Back
            </button>

            <img src="{{ asset('img/little_star.png') }}"
                 alt="Logo"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                 class="h-11 w-auto object-contain">
            <div class="hidden w-11 h-11 bg-[#C7D2E0] text-[#0A1026] font-semibold text-xs items-center justify-center rounded-sm">
                logo
            </div>

            <div class="w-16"></div>
        </div>

        <h1 class="theme-heading text-center text-2xl md:text-3xl font-bold text-[#F8F6EE] text-glow tracking-wide">
            Reset Password
        </h1>

        <div class="w-full h-[1.5px] bg-[#D4B06A] my-4"></div>

        <!-- pw baru & pesan sukses -->
        <div class="w-full min-h-[360px] flex flex-col justify-center py-2">
            <div class="w-full max-w-[360px] mx-auto space-y-4">
                <p class="theme-text-secondary text-center text-sm md:text-base text-[#C7D2E0] leading-relaxed">
                    Buat password baru minimal 8 karakter
                </p>

                <form id="resetpwForm" method="POST" novalidate class="space-y-3.5">
                    @csrf
                    <!-- pw baru -->
                    <div>
                        <label for="rp_password" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1.5">New Password</label>
                        <div class="relative">
                            <input type="password" id="rp_password" name="password"
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm md:text-base pl-3.5 pr-9 py-2.5 focus:outline-none transition-colors">
                            <button type="button" data-target="rp_password" aria-label="Toggle password visibility"
                                class="toggle-password absolute right-2.5 top-1/2 -translate-y-1/2 theme-text-secondary text-[#C7D2E0] hover:text-[#F0D79A] p-1 cursor-pointer">
                                <svg class="eye-closed w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                                <svg class="eye-open hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </button>
                        </div>
                        <p id="rpPassError" class="field-error {{ $errors->has('password') ? 'is-visible' : '' }}">
                            {{ $errors->first('password') ?: 'Password minimal 8 karakter' }}
                        </p>
                    </div>

                    <!-- konfirmasi pw baru -->
                    <div>
                        <label for="rp_password_confirmation" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1.5">Confirm New Password</label>
                        <div class="relative">
                            <input type="password" id="rp_password_confirmation" name="password_confirmation"
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm md:text-base pl-3.5 pr-9 py-2.5 focus:outline-none transition-colors">
                            <button type="button" data-target="rp_password_confirmation" aria-label="Toggle password visibility"
                                class="toggle-password absolute right-2.5 top-1/2 -translate-y-1/2 theme-text-secondary text-[#C7D2E0] hover:text-[#F0D79A] p-1 cursor-pointer">
                                <svg class="eye-closed w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                                <svg class="eye-open hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </button>
                        </div>
                        <p id="rpConfirmError" class="field-error {{ $errors->has('password_confirmation') ? 'is-visible' : '' }}">
                            {{ $errors->first('password_confirmation') ?: 'Password tidak sama' }}
                        </p>
                    </div>

                    <div class="pt-2 flex justify-center">
                        <button type="submit"
                            class="w-56 py-3 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm md:text-base rounded-md btn-glow transition-all duration-200 cursor-pointer">
                            Simpan Password Baru
                        </button>
                    </div>
                </form>

                <!-- Notif pw tersimpan -->
                <div id="resetpwSuccessBox" class="theme-notice hidden p-4 rounded-lg bg-[#0A1026]/65 border border-[#D4B06A] text-sm space-y-1.5">
                    <p class="font-semibold text-sm md:text-base text-[#F0D79A]">Password berhasil diperbarui</p>
                </div>
            </div>
        </div>

        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-4"></div>
    </main>

    <aside class="hidden md:flex flex-1 items-center justify-center relative z-10 pointer-events-none px-8 py-8">
        <img src="{{ asset('img/kapten.png') }}"
            alt="kapten"
            onerror="this.style.display='none';"
            class="max-h-[82vh] w-auto object-contain person-glow select-none">
    </aside>
</body>
</html>