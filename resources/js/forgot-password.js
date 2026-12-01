document.addEventListener('DOMContentLoaded', () => {
    const backBtn = document.getElementById('backBtn');
    const stepEmail = document.getElementById('stepEmail');
    const stepCode = document.getElementById('stepCode');

    const emailForm = document.getElementById('emailStepForm');
    const emailInput = document.getElementById('reset_email');
    const emailError = document.getElementById('resetEmailError');
    const sentEmailDisplay = document.getElementById('sentEmailDisplay');
    const demoCodeText = document.getElementById('demoCodeText');

    const codeForm = document.getElementById('codeStepForm');
    const codeInput = document.getElementById('verification_code');
    const codeError = document.getElementById('codeError');
    const changeEmailBtn = document.getElementById('changeEmailBtn');
    const resendCodeBtn = document.getElementById('resendCodeBtn');

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    let generatedCode = '';

    // Kembali ke halaman sebelumnya 
    backBtn?.addEventListener('click', () => {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = '/settings';
        }
    });

    // Isi otomatis email jika disimpan dari halaman settings
    const savedEmail = sessionStorage.getItem('tls_reset_email');
    if (savedEmail && emailInput) {
        emailInput.value = savedEmail;
    }

    function generateSixDigitCode() {
        return String(Math.floor(100000 + Math.random() * 900000));
    }

    function showCodeStep() {
        stepEmail.classList.add('hidden');
        stepCode.classList.remove('hidden');
    }

    function showEmailStep() {
        stepCode.classList.add('hidden');
        stepEmail.classList.remove('hidden');
    }

    // Validasi email & buat kode 
    emailForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = emailInput.value.trim();
        const valid = emailPattern.test(val);
        emailError.classList.toggle('is-visible', !valid);
        if (!valid) return;

        generatedCode = generateSixDigitCode();
        sessionStorage.setItem('tls_reset_email', val);
        sentEmailDisplay.textContent = val;
        demoCodeText.textContent = generatedCode;
        codeInput.value = '';
        codeError.classList.remove('is-visible');
        showCodeStep();
    });

    changeEmailBtn?.addEventListener('click', showEmailStep);

    // Kirim ulang kode verifikasi baru
    resendCodeBtn?.addEventListener('click', () => {
        generatedCode = generateSixDigitCode();
        demoCodeText.textContent = generatedCode;
        codeInput.value = '';
        codeError.classList.remove('is-visible');
    });

    //lanjut ke reset password 
    codeForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const entered = codeInput.value.trim();
        const isMatch = /^\d{6}$/.test(entered) && entered === generatedCode;
        codeError.classList.toggle('is-visible', !isMatch);

        if (isMatch) {
            sessionStorage.setItem('tls_code_verified', 'true');
            window.location.href = '/reset-password';
        }
    });
});