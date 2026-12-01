<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms &amp; Conditions</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css'])
</head>
<body class="min-h-screen w-full bg-[#142852] relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] py-8 px-4 sm:px-6 transition-colors duration-200">

    <div class="night-stars hidden md:block fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-12 left-[14%] w-1 h-1 bg-[#F0D79A] rounded-full opacity-70 animate-pulse"></div>
        <div class="absolute top-28 right-24 w-1.5 h-1.5 bg-[#F8F6EE] rounded-full opacity-60 animate-pulse"></div>
        <div class="absolute bottom-24 left-[18%] w-1 h-1 bg-[#C7D2E0] rounded-full opacity-50"></div>
        <div class="absolute top-1/2 right-16 w-1 h-1 bg-[#F0D79A] rounded-full opacity-80 animate-pulse"></div>
        <div class="absolute bottom-32 right-32 w-1 h-1 bg-[#F8F6EE] rounded-full opacity-70"></div>

        <div class="star-lane" style="top: 10%; left: 18%;">
            <div class="shooting-line" style="animation-delay: 0.4s;"></div>
        </div>
        <div class="star-lane" style="top: 18%; left: 88%;">
            <div class="shooting-line" style="animation-delay: 1.9s;"></div>
        </div>
        <div class="star-lane" style="top: 52%; left: 12%;">
            <div class="shooting-line" style="animation-delay: 3.1s;"></div>
        </div>
        <div class="star-lane" style="top: 64%; left: 92%;">
            <div class="shooting-line" style="animation-delay: 1.1s;"></div>
        </div>
    </div>

    <main id="tncPanel" class="relative z-10 w-full max-w-3xl mx-auto bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] shadow-[0_18px_45px_rgba(10,16,38,0.85)] border border-[#D4B06A]/35 rounded-xl px-6 py-7 md:px-10 md:py-9 transition-colors duration-200">

        <div class="flex items-center justify-between mb-3">
            <a href="{{ url('/register') }}" class="theme-text-secondary text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors">
                &larr; Back
            </a>
            <a href="{{ url('/') }}" title="Kembali ke Landing Page" class="inline-block transition-transform duration-200 hover:scale-105">
                <img src="{{ asset('img/little_star.png') }}"
                     alt="Logo"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                     class="h-10 w-auto object-contain">
                <div class="hidden w-10 h-10 bg-[#C7D2E0] text-[#0A1026] font-semibold text-xs items-center justify-center rounded-sm">
                    logo
                </div>
            </a>
        </div>

        <h1 class="theme-heading text-center text-2xl md:text-3xl font-bold text-[#F8F6EE] text-glow tracking-wide">
            Terms &amp; Conditions
        </h1>

        <div class="w-full h-[1.5px] bg-[#D4B06A] my-5"></div>

        <div class="space-y-5 text-sm leading-relaxed text-[#C7D2E0]">
            <section class="theme-card bg-[#0A1026]/40 border border-[#C7D2E0]/15 rounded-lg p-4 md:p-5">
                <h2 class="text-base font-semibold text-[#F0D79A] mb-1.5">
                    1. Acceptance of Terms
                </h2>
                <p class="theme-text-secondary">
                    Welcome to <span class="theme-text-primary text-[#F8F6EE] font-medium">Twinkle Little Star</span>. By creating an account or accessing our community forum, you agree to be bound by these Terms and Conditions and all applicable community rules.
                </p>
            </section>

            <section class="theme-card bg-[#0A1026]/40 border border-[#C7D2E0]/15 rounded-lg p-4 md:p-5">
                <h2 class="text-base font-semibold text-[#F0D79A] mb-1.5">
                    2. Account &amp; Star Identity
                </h2>
                <p class="theme-text-secondary">
                    You are responsible for maintaining the confidentiality of your username, email, and password. Every post, comment, and community created under your account is your responsibility.
                </p>
            </section>

            <section class="theme-card bg-[#0A1026]/40 border border-[#C7D2E0]/15 rounded-lg p-4 md:p-5">
                <h2 class="text-base font-semibold text-[#F0D79A] mb-1.5">
                    3. Community Conduct &amp; Content
                </h2>
                <ul class="theme-text-secondary list-disc list-inside space-y-1">
                    <li>Respect fellow members in every community and nested discussion.</li>
                    <li>Do not post spam, hate speech, harassment, or illegal content.</li>
                    <li>Community moderators reserve the right to remove posts or comments that violate guidelines.</li>
                </ul>
            </section>

            <section class="theme-card bg-[#0A1026]/40 border border-[#C7D2E0]/15 rounded-lg p-4 md:p-5">
                <h2 class="text-base font-semibold text-[#F0D79A] mb-1.5">
                    4. Updates to These Terms
                </h2>
                <p class="theme-text-secondary">
                    We may revise these terms from time to time as Twinkle Little Star grows. Continued use of the platform after updates means you accept the revised terms.
                </p>
            </section>
        </div>

        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-6 mb-5"></div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="theme-text-secondary text-xs text-[#C7D2E0] text-center sm:text-left">
                By clicking agree, you confirm that you have read and abide by our policy.
            </p>
            <button type="button" id="agreeTermsBtn"
                class="w-full sm:w-auto px-6 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-sm rounded-md btn-glow transition-all duration-200 cursor-pointer">
                I Agree &amp; Continue
            </button>
        </div>
    </main>

    <script>
        document.getElementById('agreeTermsBtn')?.addEventListener('click', () => {
            localStorage.setItem('tls_terms_agreed', 'true');
            window.location.href = '/register';
        });
    </script>
</body>
</html>