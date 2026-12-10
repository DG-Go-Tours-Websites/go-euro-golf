// Passkeys (WebAuthn) for the admin: sign in on the login page, and register / list on Admin > My security.
// Uses @laragear/webpass, which talks to the Laragear WebAuthn endpoints and sends the CSRF/XSRF token itself.
import Webpass from '@laragear/webpass';

const supported = Webpass.isSupported();
// findCsrfToken: send Laravel's token (the <meta name="csrf-token"> of the page) with each request (set per request: the library ignores it as a global setting).
const csrf = (path, extra = {}) => ({ path, findCsrfToken: true, ...extra });

// Login page: show the "Sign in with a passkey" button where the browser can do it.
const box = document.querySelector('[data-passkey-box]');
if (box && supported) {
    box.classList.remove('hidden');
    const error = box.querySelector('[data-passkey-error]');
    const button = box.querySelector('[data-passkey-login]');
    button.addEventListener('click', async () => {
        button.disabled = true;
        error.classList.add('hidden');
        const { success, data } = await Webpass.assert(csrf(box.dataset.optionsUrl), csrf(box.dataset.loginUrl));
        if (success && data && data.redirect) {
            window.location.assign(data.redirect);
            return;
        }
        error.textContent = 'That passkey was not accepted. Try again, or sign in with your password.';
        error.classList.remove('hidden');
        button.disabled = false;
    });
}

// Trash: confirm with a passkey before deleting permanently.
const confirmButton = document.querySelector('[data-passkey-confirm]');
if (confirmButton && supported) {
    confirmButton.classList.remove('hidden');
    confirmButton.addEventListener('click', async () => {
        confirmButton.disabled = true;
        const { success } = await Webpass.assert(csrf(confirmButton.dataset.optionsUrl), csrf(confirmButton.dataset.confirmUrl));
        if (success) {
            window.location.reload();
            return;
        }
        confirmButton.disabled = false;
        alert('That passkey was not accepted.');
    });
}

// My security page: add a passkey.
const add = document.querySelector('[data-passkey-add]');
if (add) {
    const note = document.querySelector('[data-passkey-note]');
    if (!supported) {
        add.disabled = true;
        note.textContent = 'This browser does not support passkeys.';
    } else {
        add.addEventListener('click', async () => {
            add.disabled = true;
            note.textContent = '';
            const alias = (document.querySelector('[data-passkey-name]')?.value || '').trim();
            const { success } = await Webpass.attest(csrf(add.dataset.optionsUrl), csrf(add.dataset.saveUrl, { body: { alias } }));
            if (success) {
                window.location.reload();
                return;
            }
            note.textContent = 'The passkey could not be added. Try again.';
            add.disabled = false;
        });
    }
}
