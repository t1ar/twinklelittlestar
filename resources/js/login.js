document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const loginId = document.getElementById('login_id');
    const loginPass = document.getElementById('password');
    const loginIdError = document.getElementById('loginIdError');
    const loginPassError = document.getElementById('loginPassError');
    const starField = document.getElementById('starField');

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

    function setError(el, show) {
        if (!el) return;
        el.classList.toggle('is-visible', show);
    }

    loginId?.addEventListener('input', () => {
        setError(loginIdError, !loginId.value.trim());
    });

    loginPass?.addEventListener('input', () => {
        setError(loginPassError, !loginPass.value);
    });

    loginForm?.addEventListener('submit', function (e) {
        let valid = true;

        if (!loginId?.value.trim()) {
            setError(loginIdError, true);
            valid = false;
        } else {
            setError(loginIdError, false);
        }

        if (!loginPass?.value) {
            setError(loginPassError, true);
            valid = false;
        } else {
            setError(loginPassError, false);
        }

        if (!valid) {
            e.preventDefault();
        }
    });
});