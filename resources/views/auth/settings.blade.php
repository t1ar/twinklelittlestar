<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Twinkle</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/shell.js', 'resources/js/settings.js'])
</head>
<body class="bg-[#060914] text-[#C7D2E0]">
    <x-twinkle-shell active="settings">
        <div class="py-8 px-4 sm:px-6">
            <div id="settingsContainer" class="w-full max-w-4xl mx-auto bg-[#0A0D19] border border-[#D4B06A]/35 rounded-xl px-6 py-7 md:px-10 md:py-8 shadow-2xl">
                <div class="flex items-center justify-between gap-4">
                    <h1 id="settingsTitle" class="text-xl md:text-2xl font-bold text-[#FFFFFF] text-glow tracking-wide">
                        Settings
                    </h1>
                    <a id="backNavBtn" href="{{ url('/homepage') }}"
                       class="text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] border border-[#D4B06A]/40 px-3.5 py-1.5 rounded-md nav-hover-gold transition-colors">
                        &larr; Back Home
                    </a>
                </div>

                <div class="w-full h-[1.5px] bg-[#D4B06A] my-5"></div>

                <!-- Banner Notifikasi -->
                <div id="statusBanner" class="hidden mb-5 px-4 py-2.5 rounded-md bg-[#060914] border border-[#D4B06A] text-xs text-[#F0D79A] flex items-center justify-between">
                    <span id="statusMessage">Changes saved</span>
                    <button type="button" id="closeBanner" class="hover:opacity-80 ml-3 cursor-pointer">&times;</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                    <!-- Tab Menu Settings (Tanpa Edit Profile) -->
                    <aside class="md:col-span-4 bg-[#060914] border border-[#C7D2E0]/15 rounded-lg p-2 md:p-3 flex md:flex-col items-center md:items-stretch gap-1.5 overflow-x-auto no-scrollbar">
                        <button type="button" data-tab="password-panel"
                            class="settings-tab shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-semibold bg-[#D4B06A] text-[#764E00] transition-colors cursor-pointer">
                            Password
                        </button>
                        <button type="button" data-tab="theme-panel"
                            class="settings-tab nav-hover-gold shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-medium text-[#C7D2E0] transition-colors cursor-pointer">
                            Display Mode
                        </button>
                        <button type="button" data-tab="about-panel"
                            class="settings-tab nav-hover-gold shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-medium text-[#C7D2E0] transition-colors cursor-pointer">
                            About
                        </button>
                        <a href="{{ route('notifications.index') }}#preferences"
                           class="nav-hover-gold shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-medium text-[#F0D79A] transition-colors">
                            Notifications
                        </a>
                        <div class="shrink-0 md:w-full md:pt-1.5 md:mt-0.5 md:border-t border-l md:border-l-0 pl-1.5 md:pl-0 border-[#C7D2E0]/15 flex md:flex-col items-center md:items-stretch gap-1">
                            <button type="button" id="logoutBtn"
                                class="nav-hover-gold shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-medium text-[#C7D2E0] transition-colors cursor-pointer">
                                Log Out
                            </button>
                            <button type="button" data-tab="danger-panel"
                                class="settings-tab shrink-0 md:w-full text-left px-3.5 py-2.5 rounded-md text-xs font-medium text-red-400 hover:bg-red-500/15 transition-colors cursor-pointer">
                                Delete Account
                            </button>
                        </div>
                    </aside>

                    <!-- Panel Konten Settings -->
                    <div class="md:col-span-8 min-h-[380px] flex flex-col justify-start">
                        <!-- Password -->
                        <section id="password-panel" class="settings-panel min-h-[380px] w-full bg-[#060914] border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <h2 class="text-base font-semibold text-[#FFFFFF]">Password</h2>
                                <a id="forgotPassLink" href="{{ url('/forgot-password') }}"
                                   class="text-xs font-medium text-[#D4B06A] hover:text-[#F0D79A] underline transition-colors">
                                    Forgot password?
                                </a>
                            </div>
                            <form id="passwordForm" method="POST" novalidate class="space-y-3.5">
                                @csrf
                                <div>
                                    <label for="current_password" class="block text-xs font-medium text-[#C7D2E0] mb-1">Current Password</label>
                                    <div class="flex items-center gap-2">
                                        <input type="password" id="current_password" name="current_password"
                                            class="flex-1 bg-[#0A0D19] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                                        <button type="button" id="verifyCurrPassBtn"
                                            class="px-3.5 py-1.5 rounded-md text-xs font-semibold border border-[#D4B06A] text-[#F0D79A] hover:bg-[#D4B06A] hover:text-[#764E00] transition-colors cursor-pointer shrink-0">
                                            Verify
                                        </button>
                                    </div>
                                    <p id="currPassError" class="field-error">Enter current password</p>
                                </div>

                                <div id="newPasswordFields" class="opacity-50 pointer-events-none space-y-3 pt-1 transition-opacity">
                                    <div>
                                        <label for="new_password" class="block text-xs font-medium text-[#C7D2E0] mb-1">New Password</label>
                                        <input type="password" id="new_password" name="new_password" disabled
                                            class="w-full bg-[#0A0D19] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                                        <p id="newPassError" class="field-error">New password at least 8 characters</p>
                                    </div>
                                    <div>
                                        <label for="new_password_confirmation" class="block text-xs font-medium text-[#C7D2E0] mb-1">Confirm New Password</label>
                                        <input type="password" id="new_password_confirmation" name="new_password_confirmation" disabled
                                            class="w-full bg-[#0A0D19] border-b border-[#D4B06A]/60 focus:border-[#F0D79A] text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                                        <p id="confirmNewPassError" class="field-error">New password do not match</p>
                                    </div>
                                    <div class="pt-2 flex justify-end">
                                        <button type="submit" id="savePasswordBtn" disabled
                                            class="px-6 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] font-bold text-xs rounded-md btn-glow transition-all cursor-pointer disabled:opacity-50">
                                            Update
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </section>

                        <!-- Display Mode -->
                        <section id="theme-panel" class="settings-panel min-h-[380px] w-full hidden bg-[#060914] border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6 space-y-4">
                            <h2 class="text-base font-semibold text-[#FFFFFF]">Display Mode</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                                <button type="button" data-theme="night"
                                    class="theme-option-btn text-left bg-[#0A0D19] border border-[#D4B06A] rounded-lg p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between">
                                    <span class="text-sm font-semibold text-[#FFFFFF]">Dark mode</span>
                                    <svg class="w-5 h-5 text-[#D4B06A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 4v2M16 5h2"/>
                                    </svg>
                                </button>
                                <button type="button" data-theme="light"
                                    class="theme-option-btn text-left bg-[#0A0D19] border border-[#C7D2E0]/20 rounded-lg p-4 nav-hover-gold transition-colors cursor-pointer flex items-center justify-between">
                                    <span class="text-sm font-semibold text-[#FFFFFF]">Light mode</span>
                                    <svg class="w-5 h-5 text-[#F0D79A]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="4"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                    </svg>
                                </button>
                            </div>
                        </section>

                        <!-- About -->
                        <section id="about-panel" class="settings-panel min-h-[380px] w-full hidden bg-[#060914] border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6 space-y-4">
                            <h2 class="text-base font-semibold text-[#FFFFFF]">About</h2>
                            <p class="text-xs sm:text-sm text-[#C7D2E0] leading-relaxed">
                                A calm night-sky community space where stars share stories and connect.
                            </p>
                            <a href="{{ route('tnc') }}" class="inline-block text-xs text-[#D4B06A] hover:text-[#F0D79A] underline">
                                View Terms &amp; Conditions
                            </a>
                        </section>

                        <!-- Delete Account -->
                        <section id="danger-panel" class="settings-panel min-h-[380px] w-full hidden bg-[#060914] border border-red-400/30 rounded-lg p-5 md:p-6">
                            <h2 class="text-base font-semibold text-red-400 mb-1">Delete Account</h2>
                            <p class="text-xs text-[#C7D2E0] mb-5">
                                Once your account is deleted, all of your posts, comments, and data will be permanently removed.
                            </p>
                            <form id="deleteAccountForm" method="POST" novalidate class="space-y-3">
                                @csrf
                                <div>
                                    <label for="delete_confirm_password" class="block text-xs font-medium text-[#C7D2E0] mb-1">
                                        Enter Password to Confirm
                                    </label>
                                    <input type="password" id="delete_confirm_password" name="password"
                                        class="w-full bg-[#0A0D19] border-b border-red-400/50 focus:border-red-300 text-[#FFFFFF] text-sm px-3 py-1.5 focus:outline-none">
                                    <p id="deletePassError" class="field-error">Incorrect password</p>
                                </div>
                                <div class="pt-2 flex justify-end">
                                    <button type="submit"
                                        class="px-5 py-2 bg-red-600/85 hover:bg-red-500 text-[#FFFFFF] font-semibold text-xs rounded-md transition-colors cursor-pointer">
                                        Delete My Account
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>

                <div class="w-full h-[1.5px] bg-[#D4B06A] mt-6"></div>
            </div>
        </div>

        <!-- Modal Log Out -->
        <div id="logoutModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#060914]/85 px-4">
            <div class="w-full max-w-sm bg-[#0A0D19] border border-[#D4B06A]/50 rounded-xl p-6 shadow-2xl space-y-4">
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-[#FFFFFF]">Log Out</h3>
                    <p class="text-xs text-[#C7D2E0] leading-relaxed">
                        Are you sure you want to end your current session?
                    </p>
                </div>
                <form id="logoutForm" action="{{ route('logout') }}" method="POST" class="flex items-center justify-end gap-2.5 pt-2">
                    @csrf
                    <button type="button" id="cancelLogoutBtn"
                        class="px-4 py-1.5 rounded-md text-xs font-medium text-[#C7D2E0] border border-[#C7D2E0]/30 hover:text-[#FFFFFF] transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="confirmLogoutBtn"
                        class="px-4 py-1.5 rounded-md text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] btn-glow transition-all cursor-pointer">
                        Yes
                    </button>
                </form>
            </div>
        </div>
    </x-twinkle-shell>
</body>
</html>