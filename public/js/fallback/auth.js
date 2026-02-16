function wireTogglePassword(inputId, buttonId) {
    const input = document.getElementById(inputId);
    const button = document.getElementById(buttonId);
    if (!input || !button) return;

    input.addEventListener('focus', function () {
        input.removeAttribute('readonly');
    });

    button.addEventListener('click', function () {
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';

        const eyeOpen = button.querySelector('.js-eye-open');
        const eyeClosed = button.querySelector('.js-eye-closed');
        if (eyeOpen && eyeClosed) {
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    wireTogglePassword('password', 'togglePassword');
    wireTogglePassword('registerPassword', 'toggleRegisterPassword');
    wireTogglePassword('registerPasswordConfirmation', 'toggleRegisterPasswordConfirmation');
});
