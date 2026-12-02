document.addEventListener('DOMContentLoaded', () => {
    const backBtn = document.getElementById('backBtn');
    const form = document.getElementById('resetpwForm');
    const passInput = document.getElementById('rp_password');
    const confirmInput = document.getElementById('rp_password_confirmation');
    const passError = document.getElementById('rpPassError');
    const confirmError = document.getElementById('rpConfirmError');
    const successBox = document.getElementById('resetpwSuccessBox');

    backBtn?.addEventListener('click', () => {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = '/settings';
        }
    });

    //sembunyi/tampil dan konfirmasi password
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

    // Validasi panjang password & cocok pw konfir
    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        const passVal = passInput?.value || '';
        const confirmVal = confirmInput?.value || '';

        const passOk = passVal.length >= 8;
        const confirmOk = confirmVal.length > 0 && passVal === confirmVal;

        passError?.classList.toggle('is-visible', !passOk);
        confirmError?.classList.toggle('is-visible', !confirmOk);

        if (passOk && confirmOk) {
            sessionStorage.removeItem('tls_reset_email');
            sessionStorage.removeItem('tls_code_verified');
            form.classList.add('hidden');
            successBox?.classList.remove('hidden');
        }
    });
});