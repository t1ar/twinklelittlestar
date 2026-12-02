document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registerForm');
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('password_confirmation');
    const terms = document.getElementById('terms');
    const tncLink = document.getElementById('tncLink') || document.querySelector('a[href*="tnc" i]');

    const usernameError = document.getElementById('usernameError');
    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const confirmError = document.getElementById('confirmError');
    const termsError = document.getElementById('termsError');

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    // Toggle lihat / sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const inputId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(inputId);
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');
            eyeOpen?.classList.toggle('hidden', isHidden);
            eyeClosed?.classList.toggle('hidden', !isHidden);
        });
    });

    // balik dari halaman T&C
    let hasAgreedTerms = Boolean(terms?.checked) || localStorage.getItem('tls_terms_agreed') === 'true';

    function toggleMsg(el, show, resetDefault = false) {
        if (!el) return;
        if (resetDefault && el.dataset.defaultMsg) {
            el.textContent = el.dataset.defaultMsg;
        }
        el.classList.toggle('is-visible', show);
    }

    function validateForm(checkAll = true, resetServerMsg = false) {
        let valid = true;

        if (checkAll) {
            if (!username.value.trim()) {
                toggleMsg(usernameError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(usernameError, false);
            }

            if (!email.value.trim() || !emailPattern.test(email.value.trim())) {
                toggleMsg(emailError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(emailError, false);
            }

            if (password.value.length < 8) {
                toggleMsg(passwordError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(passwordError, false);
            }

            if (!terms.checked) {
                if (termsError) {
                    termsError.textContent = hasAgreedTerms
                        ? 'Centang persetujuan terlebih dahulu.'
                        : 'Baca & klik Agree pada Terms and Conditions dulu.';
                }
                toggleMsg(termsError, true);
                valid = false;
            } else {
                toggleMsg(termsError, false);
            }
        }

        if (confirmPassword.value.length > 0 || checkAll) {
            if (password.value !== confirmPassword.value || !confirmPassword.value) {
                toggleMsg(confirmError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(confirmError, false);
            }
        }

        return valid;
    }

    // Simpan sementara sebelum pindah ke halaman T&C
    tncLink?.addEventListener('click', () => {
        sessionStorage.setItem('tls_reg_username', username.value);
        sessionStorage.setItem('tls_reg_email', email.value);
    });

    // Kembali dari halaman T&C
    const savedUsername = sessionStorage.getItem('tls_reg_username');
    if (savedUsername !== null && username) {
        username.value = savedUsername;
        sessionStorage.removeItem('tls_reg_username');
    }

    const savedEmail = sessionStorage.getItem('tls_reg_email');
    if (savedEmail !== null && email) {
        email.value = savedEmail;
        sessionStorage.removeItem('tls_reg_email');
    }

    if (localStorage.getItem('tls_terms_agreed') === 'true' && terms) {
        hasAgreedTerms = true;
        terms.checked = true;
        toggleMsg(termsError, false);
        localStorage.removeItem('tls_terms_agreed');
    }

    username?.addEventListener('input', () => toggleMsg(usernameError, !username.value.trim(), true));
    email?.addEventListener('input', () => toggleMsg(emailError, !emailPattern.test(email.value.trim()), true));
    password?.addEventListener('input', () => {
        toggleMsg(passwordError, password.value.length < 8, true);
        if (confirmPassword.value.length > 0) validateForm(false, true);
    });
    confirmPassword?.addEventListener('input', () => validateForm(false, true));

    terms?.addEventListener('change', () => {
        if (!hasAgreedTerms) {
            terms.checked = false;
            if (termsError) {
                termsError.textContent = 'Baca & klik Agree pada Terms and Conditions dulu.';
            }
            toggleMsg(termsError, true);
            return;
        }

        if (termsError) {
            termsError.textContent = 'Centang persetujuan terlebih dahulu.';
        }
        toggleMsg(termsError, !terms.checked);
    });

    // Submit ke route('register') jika valid
    form?.addEventListener('submit', function (e) {
        if (!validateForm(true, true)) {
            e.preventDefault();
        }
    });
});