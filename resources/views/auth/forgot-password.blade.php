<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/forgot-password.js'])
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

    <!-- lupa password -->
    <main id="lupapwPanel" class="relative z-10 w-full min-h-screen md:w-[40%] md:min-w-[400px] md:max-w-[560px] md:shrink-0 bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] md:shadow-[12px_0_45px_rgba(10,16,38,0.85)] px-6 py-7 md:px-10 md:py-8 flex flex-col justify-start transition-colors duration-200">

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
            Lupa Password
        </h1>

        <div class="w-full h-[1.5px] bg-[#D4B06A] my-4"></div>

        <!-- email & kode -->
        <div class="w-full min-h-[360px] flex flex-col justify-center py-2">
            <!-- Input email -->
            <div id="stepEmail" class="w-full max-w-[360px] mx-auto space-y-5">
                <p class="theme-text-secondary text-center text-sm md:text-base text-[#C7D2E0] leading-relaxed">
                    Inspo email, ntar ku kasih kode
                </p>

                <form id="emailStepForm" method="POST" novalidate class="space-y-4">
                    @csrf
                    <div>
                        <label for="reset_email" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1.5">Email</label>
                        <input type="email" id="reset_email" name="email" value="{{ old('email') }}"
                            class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm md:text-base px-3.5 py-2.5 focus:outline-none transition-colors">
                        <p id="resetEmailError" class="field-error {{ $errors->has('email') ? 'is-visible' : '' }}">
                            {{ $errors->first('email') ?: 'Emailnya g bner bos' }}
                        </p>
                    </div>

                    <div class="pt-2 flex justify-center">
                        <button type="submit"
                            class="w-56 py-3 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm md:text-base rounded-md btn-glow transition-all duration-200 cursor-pointer">
                            Send
                        </button>
                    </div>
                </form>

                <p class="theme-text-secondary text-center text-xs md:text-sm text-[#C7D2E0]/80 leading-relaxed pt-1">
                    Emailnya harus sama kayak yg terdaftar loh ya!
                </p>
            </div>

            <!--kode verifikasi-->
            <div id="stepCode" class="hidden w-full max-w-[360px] mx-auto space-y-4">
                <div class="theme-notice p-4 rounded-lg bg-[#0A1026]/60 border border-[#D4B06A]/65 text-sm leading-relaxed space-y-1.5">
                    <p class="font-semibold text-sm md:text-base text-[#F0D79A]">Kode verifikasi telah dikirim</p>
                    <p class="theme-text-secondary text-xs md:text-sm text-[#C7D2E0]">
                        Kode 6 digit dikirim ke <span id="sentEmailDisplay" class="font-semibold underline"></span> Cek email bos
                    </p>
                    <p class="text-xs md:text-sm text-[#F0D79A]/90">
                        Kode uji coba: <span id="demoCodeText" class="font-mono font-bold tracking-widest"></span>
                    </p>
                </div>

                <form id="codeStepForm" method="POST" novalidate class="space-y-3">
                    @csrf
                    <div>
                        <label for="verification_code" class="theme-field-label block text-xs md:text-sm font-medium text-[#C7D2E0] mb-1.5">Kode Verifikasi (6 digit)</label>
                        <input type="text" id="verification_code" name="code" maxlength="6" inputmode="numeric" placeholder="123456"
                            class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-base md:text-lg tracking-[0.35em] px-3.5 py-2.5 focus:outline-none transition-colors">
                        <p id="codeError" class="field-error">Kodenya salah hayoooooooo</p>
                    </div>

                    <div class="flex items-center justify-between text-xs md:text-sm pt-1">
                        <button type="button" id="changeEmailBtn" class="text-[#5B8DEF] hover:text-[#F0D79A] underline cursor-pointer">
                            Ganti email
                        </button>
                        <button type="button" id="resendCodeBtn" class="theme-text-secondary hover:underline cursor-pointer">
                            Kirim ulang kode
                        </button>
                    </div>

                    <div class="pt-2 flex justify-center">
                        <button type="submit"
                            class="w-56 py-3 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm md:text-base rounded-md btn-glow transition-all duration-200 cursor-pointer">
                            Verifikasi Kode
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-4"></div>
    </main>

    <aside class="hidden md:flex flex-1 items-center justify-center relative z-10 pointer-events-none px-8 py-8">
        <img src="{{ asset('img/kapten.png') }}" alt="kapten" onerror="this.style.display='none';"
            class="max-h-[82vh] w-auto object-contain person-glow select-none">
    </aside>
</body>
</html>