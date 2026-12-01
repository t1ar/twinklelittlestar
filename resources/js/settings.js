document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('.settings-tab');
    const panels = document.querySelectorAll('.settings-panel');
    const statusBanner = document.getElementById('statusBanner');
    const statusMessage = document.getElementById('statusMessage');
    const closeBanner = document.getElementById('closeBanner');

    // Menampilkan perubahan
    function showStatus(msg) {
        if (!statusBanner || !statusMessage) return;
        statusMessage.textContent = msg;
        statusBanner.classList.remove('hidden');
    }

    closeBanner?.addEventListener('click', () => {
        statusBanner?.classList.add('hidden');
    });

    // Atur pindah konten
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const targetId = tab.getAttribute('data-tab');

            panels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.id !== targetId);
            });

            tabs.forEach((t) => {
                const isDanger = t.getAttribute('data-tab') === 'danger-panel';
                t.classList.remove('bg-[#D4B06A]', 'text-[#0A1026]', 'font-semibold');
                t.classList.add('font-medium', isDanger ? 'theme-danger-tab' : 'theme-tab-idle');
            });

            tab.classList.remove('theme-tab-idle', 'theme-danger-tab', 'font-medium');
            tab.classList.add('bg-[#D4B06A]', 'text-[#0A1026]', 'font-semibold');
            tab.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            statusBanner?.classList.add('hidden');
        });
    });

    // Pengaturan tema
    const themeButtons = document.querySelectorAll('.theme-option-btn');

    function applyTheme(mode, notify = false) {
        const isLight = mode === 'light';
        document.documentElement.classList.toggle('light-theme', isLight);
        localStorage.setItem('theme', isLight ? 'light' : 'dark');

        themeButtons.forEach((btn) => {
            const active = btn.getAttribute('data-theme') === (isLight ? 'light' : 'night');
            btn.classList.toggle('border-[#D4B06A]', active);
            btn.classList.toggle('border-[#C7D2E0]/20', !active);
        });

        if (notify) {
            showStatus(isLight ? 'Switched to Lightmode.' : 'Switched to Nightmode.');
        }
    }

    themeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyTheme(btn.getAttribute('data-theme'), false);
        });
    });

    applyTheme(localStorage.getItem('theme') === 'light' ? 'light' : 'night', false);

    function toggleError(el, show) {
        if (!el) return;
        el.classList.toggle('is-visible', show);
    }

    // Profile
    const profileDisplayView = document.getElementById('profileDisplayView');
    const profileForm = document.getElementById('profileForm');
    const editProfileBtn = document.getElementById('editProfileBtn');
    const cancelEditBtn = document.getElementById('cancelEditBtn');

    const dispUsername = document.getElementById('disp_username');
    const dispName = document.getElementById('disp_name');
    const dispEmail = document.getElementById('disp_email');
    const dispBio = document.getElementById('disp_bio');

    const inputUsername = document.getElementById('set_username');
    const inputName = document.getElementById('set_name');
    const inputEmail = document.getElementById('set_email');
    const inputBio = document.getElementById('set_bio');

    function setEditMode(isEditing) {
        profileDisplayView?.classList.toggle('hidden', isEditing);
        profileForm?.classList.toggle('hidden', !isEditing);
        editProfileBtn?.classList.toggle('hidden', isEditing);
    }

    editProfileBtn?.addEventListener('click', () => {
        if (inputUsername && dispUsername) {
            inputUsername.value = dispUsername.textContent.replace(/^@/, '');
        }
        if (inputName && dispName) {
            inputName.value = dispName.textContent;
        }
        if (inputEmail && dispEmail) {
            inputEmail.value = dispEmail.textContent;
        }
        if (inputBio && dispBio) {
            inputBio.value = dispBio.classList.contains('italic') ? '' : dispBio.textContent;
        }
        setEditMode(true);
    });

    cancelEditBtn?.addEventListener('click', () => {
        toggleError(document.getElementById('setUsernameError'), false);
        toggleError(document.getElementById('setNameError'), false);
        toggleError(document.getElementById('setEmailError'), false);
        setEditMode(false);
    });

    profileForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const usernameVal = inputUsername?.value.trim().replace(/^@/, '') || '';
        const nameVal = inputName?.value.trim() || '';
        const emailVal = inputEmail?.value.trim() || '';
        const bioVal = inputBio?.value.trim() || '';
        const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);

        toggleError(document.getElementById('setUsernameError'), !usernameVal);
        toggleError(document.getElementById('setNameError'), !nameVal);
        toggleError(document.getElementById('setEmailError'), !emailValid);

        if (usernameVal && nameVal && emailValid) {
            if (dispUsername) dispUsername.textContent = `@${usernameVal}`;
            if (dispName) dispName.textContent = nameVal;
            if (dispEmail) dispEmail.textContent = emailVal;

            if (dispBio) {
                if (bioVal) {
                    dispBio.textContent = bioVal;
                    dispBio.classList.remove('italic');
                } else {
                    dispBio.textContent = 'No bio added yet.';
                    dispBio.classList.add('italic');
                }
            }

            setEditMode(false);
            showStatus('Profile information updated.');
        }
    });

    // Verifikasi password lama agar kolom password baru aktif
    const verifyCurrPassBtn = document.getElementById('verifyCurrPassBtn');
    const newPasswordFields = document.getElementById('newPasswordFields');
    const newPassInput = document.getElementById('new_password');
    const confirmNewPassInput = document.getElementById('new_password_confirmation');
    const savePasswordBtn = document.getElementById('savePasswordBtn');

    verifyCurrPassBtn?.addEventListener('click', () => {
        const currInput = document.getElementById('current_password');
        const currVal = currInput?.value || '';

        if (!currVal) {
            toggleError(document.getElementById('currPassError'), true);
            return;
        }

        toggleError(document.getElementById('currPassError'), false);
        newPasswordFields?.classList.remove('opacity-50', 'pointer-events-none');
        if (newPassInput) newPassInput.disabled = false;
        if (confirmNewPassInput) confirmNewPassInput.disabled = false;
        if (savePasswordBtn) savePasswordBtn.disabled = false;
    });

    // Validasi form password
    document.getElementById('passwordForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const curr = document.getElementById('current_password')?.value || '';
        const next = document.getElementById('new_password')?.value || '';
        const confirm = document.getElementById('new_password_confirmation')?.value || '';

        toggleError(document.getElementById('currPassError'), !curr);
        toggleError(document.getElementById('newPassError'), next.length < 8);
        toggleError(document.getElementById('confirmNewPassError'), !confirm || next !== confirm);

        if (curr && next.length >= 8 && next === confirm) {
            e.target.reset();
            showStatus('Password updated successfully.');
        }
    });

    // Konfirmasi hapus akun
    document.getElementById('deleteAccountForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const pass = document.getElementById('delete_confirm_password')?.value || '';
        toggleError(document.getElementById('deletePassError'), !pass);

        if (pass && window.confirm('Are you sure you want to permanently delete your account?')) {
            window.location.href = '/';
        }
    });

    // Simpan email sebelum ke halaman forgot password
    const forgotPassLink = document.getElementById('forgotPassLink');
    const dispEmailEl = document.getElementById('disp_email');
    if (forgotPassLink) {
        forgotPassLink.addEventListener('click', () => {
            if (dispEmailEl) {
                sessionStorage.setItem('tls_reset_email', dispEmailEl.textContent.trim());
            }
        });
    }

    // Konfirmasi Log Out
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');

    if (logoutBtn && logoutModal) {
        logoutBtn.addEventListener('click', () => {
            logoutModal.classList.remove('hidden');
        });
    }
    cancelLogoutBtn?.addEventListener('click', () => {
        logoutModal?.classList.add('hidden');
    });
    logoutModal?.addEventListener('click', (e) => {
        if (e.target === logoutModal) {
            logoutModal.classList.add('hidden');
        }
    });
    confirmLogoutBtn?.addEventListener('click', () => {
        sessionStorage.removeItem('tls_settings_from');
        window.location.href = '/login';
    });

    // Sembunyikan password
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            btn.querySelector('.eye-closed')?.classList.toggle('hidden', isHidden);
            btn.querySelector('.eye-open')?.classList.toggle('hidden', !isHidden);
        });
    });
});