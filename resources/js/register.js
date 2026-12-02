document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registerForm');
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('password_confirmation');
    const terms = document.getElementById('terms');

    const starField = document.getElementById('starField');
    const tncModal = document.getElementById('tncModal');
    const openTncModalBtn = document.getElementById('openTncModalBtn');
    const closeTncModalBtn = document.getElementById('closeTncModalBtn');
    const cancelTncModalBtn = document.getElementById('cancelTncModalBtn');
    const agreeTncModalBtn = document.getElementById('agreeTncModalBtn');

    const usernameError = document.getElementById('usernameError');
    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const confirmError = document.getElementById('confirmError');
    const termsError = document.getElementById('termsError');

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    let hasAgreedTerms = Boolean(terms?.checked);

    if (terms && !hasAgreedTerms) {
        terms.checked = false;
    }

    if (starField) {
        const totalStars = 85;
        const sizes = [1, 1.5, 2, 2.5];
        const colors = ['#F8F6EE', '#C7D2E0', '#F0D79A'];

        for (let i = 0; i < totalStars; i++) {
            const star = document.createElement('span');
            const size = sizes[Math.floor(Math.random() * sizes.length)];
            const color = colors[Math.floor(Math.random() * colors.length)];

            const leftPct = 41 + Math.random() * 57;
            const topPct = 3 + Math.random() * 94;
            const duration = (2.4 + Math.random() * 4.2).toFixed(2) + 's';
            const delay = (-Math.random() * 5).toFixed(2) + 's';

            star.className = 'sky-star';
            star.style.width = size + 'px';
            star.style.height = size + 'px';
            star.style.left = leftPct.toFixed(2) + '%';
            star.style.top = topPct.toFixed(2) + '%';
            star.style.backgroundColor = color;
            star.style.boxShadow = size >= 2 ? `0 0 ${size * 2.5}px rgba(248, 246, 238, 0.45)` : 'none';
            star.style.animationDuration = duration;
            star.style.animationDelay = delay;

            starField.appendChild(star);
        }
    }

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const inputId = btn.getAttribute('data-toggle-password');
        const input = document.getElementById(inputId);
        const eyeOpen = btn.querySelector('.eye-open');
        const eyeClosed = btn.querySelector('.eye-closed');

        function syncEyeIcon() {
            if (!input) return;
            const isVisible = input.type === 'text';
            eyeOpen?.classList.toggle('hidden', !isVisible);
            eyeClosed?.classList.toggle('hidden', isVisible);
        }

        syncEyeIcon();

        btn.addEventListener('click', () => {
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            syncEyeIcon();
        });
    });

    function toggleMsg(el, show, resetDefault = false) {
        if (!el) return;
        if (resetDefault && el.dataset.defaultMsg) {
            el.textContent = el.dataset.defaultMsg;
        }
        el.classList.toggle('is-visible', show);
    }

    function openTncModal() {
        tncModal?.classList.remove('hidden');
    }

    function closeTncModal() {
        tncModal?.classList.add('hidden');
    }

    openTncModalBtn?.addEventListener('click', openTncModal);
    closeTncModalBtn?.addEventListener('click', closeTncModal);
    cancelTncModalBtn?.addEventListener('click', closeTncModal);

    tncModal?.addEventListener('click', (e) => {
        if (e.target === tncModal) {
            closeTncModal();
        }
    });

    agreeTncModalBtn?.addEventListener('click', () => {
        hasAgreedTerms = true;
        if (terms) {
            terms.checked = true;
        }
        toggleMsg(termsError, false, true);
        closeTncModal();
    });

    terms?.addEventListener('click', (e) => {
        if (!hasAgreedTerms) {
            e.preventDefault();
            terms.checked = false;
            if (termsError) {
                termsError.textContent = 'Baca & klik I Agree pada Terms and Conditions dulu.';
            }
            toggleMsg(termsError, true);
        }
    });

    terms?.addEventListener('change', () => {
        if (!hasAgreedTerms) {
            terms.checked = false;
            if (termsError) {
                termsError.textContent = 'Baca & klik I Agree pada Terms and Conditions dulu.';
            }
            toggleMsg(termsError, true);
            return;
        }

        toggleMsg(termsError, !terms.checked, true);
    });

    function validateForm(checkAll = true, resetServerMsg = false) {
        let valid = true;

        if (checkAll) {
            if (!username?.value.trim()) {
                toggleMsg(usernameError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(usernameError, false);
            }

            if (!email?.value.trim() || !emailPattern.test(email.value.trim())) {
                toggleMsg(emailError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(emailError, false);
            }

            if ((password?.value.length || 0) < 8) {
                toggleMsg(passwordError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(passwordError, false);
            }

            if (!terms?.checked || !hasAgreedTerms) {
                if (termsError && !hasAgreedTerms) {
                    termsError.textContent = 'Baca & klik I Agree pada Terms and Conditions dulu.';
                }
                toggleMsg(termsError, true, hasAgreedTerms && resetServerMsg);
                valid = false;
            } else {
                toggleMsg(termsError, false);
            }
        }

        if ((confirmPassword?.value.length || 0) > 0 || checkAll) {
            if (password?.value !== confirmPassword?.value || !confirmPassword?.value) {
                toggleMsg(confirmError, true, resetServerMsg);
                valid = false;
            } else {
                toggleMsg(confirmError, false);
            }
        }

        return valid;
    }

    username?.addEventListener('input', () => toggleMsg(usernameError, !username.value.trim(), true));
    email?.addEventListener('input', () => toggleMsg(emailError, !emailPattern.test(email.value.trim()), true));
    password?.addEventListener('input', () => {
        toggleMsg(passwordError, password.value.length < 8, true);
        if ((confirmPassword?.value.length || 0) > 0) validateForm(false, true);
    });
    confirmPassword?.addEventListener('input', () => validateForm(false, true));

    form?.addEventListener('submit', function (e) {
        if (!validateForm(true, true)) {
            e.preventDefault();
        }
    });
});