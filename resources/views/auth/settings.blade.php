<?php
    $user = auth()->user();$rawUsername = $user->username ?? ($user->name ?? 'user');
    $cleanUsername = ltrim((string) $rawUsername, '@');$displayName = $user->name ?? $cleanUsername;
    $userEmail =$user->email ?? '';
    $userBio =$user->bio ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.add('light-theme');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Borel&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/anu.css', 'resources/js/settings.js'])
</head>
<body class="min-h-screen w-full bg-[#0A1026] relative overflow-x-hidden overflow-y-auto text-[#F8F6EE] py-8 px-4 sm:px-6 transition-colors duration-200">

    <div id="starField" class="night-stars hidden md:block fixed inset-0 pointer-events-none z-[1] overflow-hidden" aria-hidden="true"></div>

    <main id="settingsContainer" class="relative z-10 w-full max-w-4xl mx-auto bg-[#142852] shadow-[0_18px_45px_rgba(10,16,38,0.85)] border border-[#D4B06A]/35 rounded-xl px-6 py-7 md:px-10 md:py-8 transition-colors duration-200">

        <div class="flex items-center justify-between gap-4">
            <h1 id="settingsTitle" class="text-xl md:text-2xl font-bold text-[#F8F6EE] text-glow tracking-wide">
                Settings
            </h1>

            <a id="backNavBtn" href="{{ url('/homepage') }}"
               class="theme-btn-outline text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] border border-[#C7D2E0]/30 px-3.5 py-1.5 rounded-md transition-colors">
                &larr; Back Home
            </a>
        </div>

        <div class="w-full h-[1.5px] bg-[#D4B06A] my-5"></div>

        <!-- banner notif perubahan -->
        <div id="statusBanner" class="hidden mb-5 px-4 py-2.5 rounded-md bg-[#0A1026]/80 border border-[#D4B06A] text-xs text-[#F0D79A] flex items-center justify-between">
            <span id="statusMessage">Changes saved</span>
            <button type="button" id="closeBanner" class="theme-text-secondary hover:opacity-80 ml-3 cursor-pointer">&times;</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

            <!-- navbar tab settings -->
            <aside class="theme-card md:col-span-4 bg-[#0A1026]/45 border border-[#C7D2E0]/15 rounded-lg p-2 md:p-3 flex md:flex-col items-center md:items-stretch gap-1.5 overflow-x-auto no-scrollbar">
                <button type="button" data-tab="profile-panel"
                    class="settings-tab shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-semibold bg-[#D4B06A] text-[#0A1026] transition-colors cursor-pointer">
                    Profile
                </button>
                <button type="button" data-tab="password-panel"
                    class="settings-tab theme-tab-idle shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                    Password
                </button>
                <button type="button" data-tab="theme-panel"
                    class="settings-tab theme-tab-idle shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                    Theme
                </button>
                <button type="button" data-tab="about-panel"
                    class="settings-tab theme-tab-idle shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                    About
                </button>

                <div class="theme-divider shrink-0 md:w-full md:pt-1.5 md:mt-0.5 md:border-t border-l md:border-l-0 pl-1.5 md:pl-0 border-[#C7D2E0]/20 flex md:flex-col items-center md:items-stretch gap-1">
                    <button type="button" id="logoutBtn"
                        class="theme-tab-idle shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                        Log Out
                    </button>
                    <button type="button" data-tab="danger-panel"
                        class="settings-tab theme-danger-tab shrink-0 md:w-full text-left px-3.5 py-2 md:py-2.5 rounded-full md:rounded-md text-xs font-medium text-red-300 hover:text-red-200 transition-colors cursor-pointer">
                        Delete Account
                    </button>
                </div>
            </aside>

            <!-- settings -->
            <div class="md:col-span-8 min-h-[430px] md:min-h-[460px] flex flex-col justify-start">

                <!-- profile -->
                <section id="profile-panel" class="settings-panel min-h-[430px] md:min-h-[460px] w-full theme-card bg-[#0A1026]/45 border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="theme-text-secondary text-base font-semibold text-[#F0D79A]">Profile Information</h2>
                        <button type="button" id="editProfileBtn"
                            class="theme-btn-outline px-3.5 py-1.5 rounded-md text-xs font-semibold border border-[#D4B06A] text-[#F0D79A] hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer">
                            Edit Profile
                        </button>
                    </div>

                    <!-- liat profil -->
                    <div id="profileDisplayView" class="space-y-3">
                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5 flex items-center gap-3.5">
                            <div class="w-14 h-14 rounded-full overflow-hidden bg-[#142852] border border-[#D4B06A]/50 shrink-0 flex items-center justify-center">
                                <img id="disp_avatar" src="" alt="Foto Profil" class="hidden w-full h-full object-cover">
                                <span id="disp_avatar_placeholder" class="text-xs font-semibold text-[#F0D79A]">Foto</span>
                            </div>
                            <div>
                                <span class="theme-field-label block text-[11px] uppercase tracking-wider text-[#C7D2E0]/75">pp</span>
                            </div>
                        </div>

                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5">
                            <span class="theme-field-label block text-[11px] uppercase tracking-wider text-[#C7D2E0]/75">Username</span>
                            <p id="disp_username" class="theme-field-value text-sm font-medium text-[#F8F6EE] mt-0.5">{{ '@' . $cleanUsername }}</p>
                        </div>

                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5">
                            <span class="theme-field-label block text-[11px] uppercase tracking-wider text-[#C7D2E0]/75">Display Name</span>
                            <p id="disp_name" class="theme-field-value text-sm font-medium text-[#F8F6EE] mt-0.5">{{ $displayName }}</p>
                        </div>

                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5">
                            <span class="theme-field-label block text-[11px] uppercase tracking-wider text-[#C7D2E0]/75">Email</span>
                            <p id="disp_email" class="theme-field-value text-sm font-medium text-[#F8F6EE] mt-0.5">{{ $userEmail }}</p>
                        </div>

                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5">
                            <span class="theme-field-label block text-[11px] uppercase tracking-wider text-[#C7D2E0]/75">Bio</span>
                            <p id="disp_bio" class="theme-text-secondary text-sm text-[#C7D2E0] mt-0.5 {{ $userBio ? '' : 'italic' }}">{{ $userBio ?: 'No bio added yet.' }}</p>
                        </div>
                    </div>

                    <!-- edit profil -->
                    <form id="profileForm" method="POST" enctype="multipart/form-data" novalidate class="hidden space-y-3">
                        @csrf

                        <!-- ganti foto profil -->
                        <div class="theme-field-box bg-[#0A1026]/55 border border-[#C7D2E0]/15 rounded-md px-3.5 py-2.5 flex items-center gap-3.5">
                            <div class="w-14 h-14 rounded-full overflow-hidden bg-[#142852] border border-[#D4B06A]/50 shrink-0 flex items-center justify-center">
                                <img id="edit_avatar_preview" src="" alt="Preview Foto" class="hidden w-full h-full object-cover">
                                <span id="edit_avatar_placeholder" class="text-xs font-semibold text-[#F0D79A]">Photo</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <label for="set_avatar" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Change profile photo</label>
                                <input type="file" id="set_avatar" name="avatar" accept="image/*"
                                    class="block w-full text-xs text-[#C7D2E0] file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border file:border-[#D4B06A]/60 file:text-xs file:font-semibold file:bg-[#0A1026]/60 file:text-[#F0D79A] hover:file:bg-[#D4B06A] hover:file:text-[#0A1026] cursor-pointer">
                            </div>
                        </div>

                        <div>
                            <label for="set_username" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Username</label>
                            <input type="text" id="set_username" name="username" value="{{ $cleanUsername }}"
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                            <p id="setUsernameError" class="field-error">Username is required</p>
                        </div>

                        <div>
                            <label for="set_name" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Display Name</label>
                            <input type="text" id="set_name" name="name" value="{{ $displayName }}"
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                            <p id="setNameError" class="field-error">Display name is required</p>
                        </div>

                        <div>
                            <label for="set_email" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Email</label>
                            <input type="email" id="set_email" name="email" value="{{ $userEmail }}"
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                            <p id="setEmailError" class="field-error">Invalid email format</p>
                        </div>

                        <div>
                            <label for="set_bio" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Bio</label>
                            <textarea id="set_bio" name="bio" rows="3" placeholder="Tell other stars about yourself..."
                                class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors resize-none">{{ $userBio }}</textarea>
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2.5">
                            <button type="button" id="cancelEditBtn"
                                class="theme-btn-outline px-4 py-2 rounded-md text-xs font-medium text-[#C7D2E0] hover:text-[#F8F6EE] border border-[#C7D2E0]/30 transition-colors cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                class="px-6 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-xs rounded-md btn-glow transition-all duration-200 cursor-pointer">
                                Save 
                            </button>
                        </div>
                    </form>
                </section>

                <!-- password -->
                <section id="password-panel" class="settings-panel min-h-[430px] md:min-h-[460px] w-full theme-card hidden bg-[#0A1026]/45 border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h2 class="theme-text-secondary text-base font-semibold text-[#F0D79A]">Password</h2>
                        <a id="forgotPassLink" href="{{ url('/forgot-password') }}"
                           class="text-xs font-medium text-[#5B8DEF] hover:text-[#F0D79A] underline transition-colors">
                            Forgot password?
                        </a>
                    </div>

                    <form id="passwordForm" method="POST" novalidate class="space-y-3">
                        @csrf
                        <div>
                            <label for="current_password" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Current Password</label>
                            <div class="flex items-center gap-2">
                                <input type="password" id="current_password" name="current_password"
                                    class="theme-input flex-1 bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                                <button type="button" id="verifyCurrPassBtn"
                                    class="theme-btn-outline px-3.5 py-1.5 rounded-md text-xs font-semibold border border-[#D4B06A] text-[#F0D79A] hover:bg-[#D4B06A] hover:text-[#0A1026] transition-colors cursor-pointer shrink-0">
                                    Verify
                                </button>
                            </div>
                            <p id="currPassError" class="field-error">Enter current password</p>
                        </div>

                        <div id="newPasswordFields" class="opacity-50 pointer-events-none space-y-3 pt-1 transition-opacity">
                            <div>
                                <label for="new_password" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">New Password</label>
                                <div class="relative">
                                    <input type="password" id="new_password" name="new_password" disabled
                                        class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm pl-3 pr-9 py-1.5 focus:outline-none transition-colors disabled:cursor-not-allowed">
                                    <button type="button" data-target="new_password" aria-label="Toggle password visibility"
                                        class="toggle-password absolute right-2 top-1/2 -translate-y-1/2 theme-text-secondary text-[#C7D2E0] hover:text-[#F0D79A] p-1 cursor-pointer">
                                        <svg class="eye-closed w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                        </svg>
                                        <svg class="eye-open hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </button>
                                </div>
                                <p id="newPassError" class="field-error">New password at least 8 characters</p>
                            </div>

                            <div>
                                <label for="new_password_confirmation" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">Confirm New Password</label>
                                <div class="relative">
                                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" disabled
                                        class="theme-input w-full bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/60 focus:border-[#F0D79A] text-[#F8F6EE] text-sm pl-3 pr-9 py-1.5 focus:outline-none transition-colors disabled:cursor-not-allowed">
                                    <button type="button" data-target="new_password_confirmation" aria-label="Toggle password visibility"
                                        class="toggle-password absolute right-2 top-1/2 -translate-y-1/2 theme-text-secondary text-[#C7D2E0] hover:text-[#F0D79A] p-1 cursor-pointer">
                                        <svg class="eye-closed w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                        </svg>
                                        <svg class="eye-open hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </button>
                                </div>
                                <p id="confirmNewPassError" class="field-error">New password do not match</p>
                            </div>

                            <div class="pt-2 flex justify-end">
                                <button type="submit" id="savePasswordBtn" disabled
                                    class="px-6 py-2 bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] font-bold text-xs rounded-md btn-glow transition-all duration-200 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                    Update
                                </button>
                            </div>
                        </div>
                    </form>
                </section>

                <!-- theme -->
                <section id="theme-panel" class="settings-panel min-h-[430px] md:min-h-[460px] w-full theme-card hidden bg-[#0A1026]/45 border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6 space-y-4">
                    <div>
                        <h2 class="theme-text-secondary text-base font-semibold text-[#F0D79A]">Theme</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                        <button type="button" data-theme="light"
                            class="theme-option-btn theme-field-box text-left bg-[#0A1026]/55 border border-[#C7D2E0]/20 rounded-lg p-4 transition-colors cursor-pointer">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="theme-field-value text-sm font-semibold text-[#F8F6EE]">Light mode</span>
                            </div>
                        </button>

                        <button type="button" data-theme="night"
                            class="theme-option-btn theme-field-box text-left bg-[#0A1026]/55 border border-[#D4B06A] rounded-lg p-4 transition-colors cursor-pointer">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="theme-field-value text-sm font-semibold text-[#F8F6EE]">Night mode</span>
                            </div>
                        </button>
                    </div>
                </section>

                <!-- about -->
                <section id="about-panel" class="settings-panel min-h-[430px] md:min-h-[460px] w-full theme-card hidden bg-[#0A1026]/45 border border-[#C7D2E0]/15 rounded-lg p-5 md:p-6 space-y-4">
                    <div>
                        <h2 class="theme-text-secondary text-base font-semibold text-[#F0D79A]">About</h2>
                    </div>

                    <div id="aboutContent" class="min-h-[90px] text-xs sm:text-sm text-[#C7D2E0] leading-relaxed">
                        A calm night-sky community space where stars share stories and connect
                    </div>
                </section>

                <!-- delete account -->
                <section id="danger-panel" class="settings-panel min-h-[430px] md:min-h-[460px] w-full theme-danger-card hidden bg-[#0A1026]/45 border border-red-400/30 rounded-lg p-5 md:p-6">
                    <h2 class="theme-danger-title text-base font-semibold text-red-300 mb-1">Delete Account</h2>
                    <p class="theme-text-secondary text-xs text-[#C7D2E0] mb-5">
                        Once your account is deleted, all of your posts, comments, and data will be permanently removed
                    </p>

                    <form id="deleteAccountForm" method="POST" novalidate class="space-y-3">
                        @csrf
                        <div>
                            <label for="delete_confirm_password" class="theme-field-label block text-xs font-medium text-[#C7D2E0] mb-1">
                                Enter Password to Confirm
                            </label>
                            <input type="password" id="delete_confirm_password" name="password"
                                class="theme-danger-input w-full bg-[#C7D2E0]/15 border-b border-red-400/50 focus:border-red-300 text-[#F8F6EE] text-sm px-3 py-1.5 focus:outline-none transition-colors">
                            <p id="deletePassError" class="field-error">Incorrect password</p>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit"
                                class="px-5 py-2 bg-red-600/85 hover:bg-red-500 text-[#F8F6EE] font-semibold text-xs rounded-md transition-colors cursor-pointer">
                                Delete My Account
                            </button>
                        </div>
                    </form>
                </section>

            </div>
        </div>

        <div class="w-full h-[1.5px] bg-[#D4B06A] mt-6"></div>
    </main>

    <!-- log out -->
    <div id="logoutModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#0A1026]/80 px-4">
        <div class="w-full max-w-sm bg-[#142852] border border-[#D4B06A]/50 rounded-xl p-6 shadow-2xl space-y-4 theme-modal-box">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-[#F0D79A]">Log Out</h3>
                <p class="text-xs text-[#C7D2E0] leading-relaxed">
                    Are you sure you want to end your current session?
                </p>
            </div>

            <form id="logoutForm" action="{{ route('logout') }}" method="POST" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                <button type="button" id="cancelLogoutBtn"
                    class="theme-btn-outline px-4 py-1.5 rounded-md text-xs font-medium text-[#C7D2E0] border border-[#C7D2E0]/30 hover:text-[#F8F6EE] transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="submit" id="confirmLogoutBtn"
                    class="px-4 py-1.5 rounded-md text-xs font-bold bg-[#D4B06A] hover:bg-[#F0D79A] text-[#0A1026] btn-glow transition-all cursor-pointer">
                    Yes
                </button>
            </form>
        </div>
    </div>
</body>
</html>