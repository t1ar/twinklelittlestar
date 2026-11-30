const loginForm = document.getElementById('loginForm');
const loginId = document.getElementById('login_id');
const loginPass = document.getElementById('password');
const loginIdError = document.getElementById('loginIdError');
const loginPassError = document.getElementById('loginPassError');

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

    if (!loginId.value.trim()) {
        setError(loginIdError, true);
        valid = false;
    } else {
        setError(loginIdError, false);
    }

    if (!loginPass.value) {
        setError(loginPassError, true);
        valid = false;
    } else {
        setError(loginPassError, false);
    }

    if (!valid) {
        e.preventDefault();
    }
});