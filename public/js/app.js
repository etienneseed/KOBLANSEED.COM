/**
 * Show/hide toggle for password fields rendered by <x-form.password>.
 */
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (!toggle) {
        return;
    }

    const input = document.getElementById(toggle.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';

    toggle.setAttribute('aria-pressed', String(reveal));
    toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');

    const icon = toggle.querySelector('.bi');
    icon?.classList.toggle('bi-eye', !reveal);
    icon?.classList.toggle('bi-eye-slash', reveal);
});
