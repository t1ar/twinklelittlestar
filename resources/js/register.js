const form = document.getElementById('registerForm');
const username = document.getElementById('username');
const email = document.getElementById('email');
const password = document.getElementById('password');
const confirmPassword = document.getElementById('password_confirmation');
const terms = document.getElementById('terms');

const usernameError = document.getElementById('usernameError');
const emailError = document.getElementById('emailError');
const passwordError = document.getElementById('passwordError');
const confirmError = document.getElementById('confirmError');
const termsError = document.getElementById('termsError');

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function toggleMsg(el, show) {
    if (!el) return;
    el.classList.toggle('is-visible', show);
}

function validateForm(checkAll = true) {
    let valid = true;

    if (checkAll) {
        if (!username.value.trim()) {
            toggleMsg(usernameError, true);
            valid = false;
        } else {
            toggleMsg(usernameError, false);
        }

        if (!email.value.trim() || !emailPattern.test(email.value.trim())) {
            toggleMsg(emailError, true);
            valid = false;
        } else {
            toggleMsg(emailError, false);
        }

        if (password.value.length < 8) {
            toggleMsg(passwordError, true);
            valid = false;
        } else {
            toggleMsg(passwordError, false);
        }

        if (!terms.checked) {
            toggleMsg(termsError, true);
            valid = false;
        } else {
            toggleMsg(termsError, false);
        }
    }

    if (confirmPassword.value.length > 0 || checkAll) {
        if (password.value !== confirmPassword.value || !confirmPassword.value) {
            toggleMsg(confirmError, true);
            valid = false;
        } else {
            toggleMsg(confirmError, false);
        }
    }

    return valid;
}

username?.addEventListener('input', () => toggleMsg(usernameError, !username.value.trim()));
email?.addEventListener('input', () => toggleMsg(emailError, !emailPattern.test(email.value.trim())));
password?.addEventListener('input', () => {
    toggleMsg(passwordError, password.value.length < 8);
    if (confirmPassword.value.length > 0) validateForm(false);
});
confirmPassword?.addEventListener('input', () => validateForm(false));
terms?.addEventListener('change', () => toggleMsg(termsError, !terms.checked));

form?.addEventListener('submit', function (e) {
    if (!validateForm(true)) {
        e.preventDefault();
    }
});