import { initSubmitOnce } from './components/submit-once';

document.addEventListener('DOMContentLoaded', () => {
    initSubmitOnce();
    initPasswordToggles();
});

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        button.addEventListener('click', () => {
            const inputId = button.getAttribute('data-password-toggle');
            const input = inputId ? document.getElementById(inputId) : null;
            const icon = button.querySelector('i');

            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            const isPassword = input.type === 'password';

            input.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');

            if (icon !== null) {
                icon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            }
        });
    });
}
