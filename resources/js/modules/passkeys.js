/*
 * Passkeys (inloggen zonder wachtwoord) via @laravel/passkeys. Alleen dit
 * stukje heeft JavaScript nodig, omdat de browser de passkey maakt of controleert.
 */
import { Passkeys } from '@laravel/passkeys';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
Passkeys.configure({ fetch: { headers: { 'X-CSRF-TOKEN': csrf } } });

function showError(element, message) {
    element.textContent = message;
    element.classList.remove('hidden');
}

// Bijvoorbeeld "Chrome op Windows", als voorstel voor de naam.
function deviceName() {
    const ua = navigator.userAgent;
    const browser = [
        [/Edg|Edge/, 'Edge'],
        [/OPR|Opera|OPiOS/, 'Opera'],
        [/Firefox|FxiOS/, 'Firefox'],
        [/Chrome|CriOS/, 'Chrome'],
        [/Safari/, 'Safari'],
    ].find(([p]) => p.test(ua))?.[1];
    const os = [
        [/iPhone/, 'iPhone'],
        [/iPad/, 'iPad'],
        [/Android/, 'Android'],
        [/Mac/, 'Mac'],
        [/Windows/, 'Windows'],
    ].find(([p]) => p.test(ua))?.[1];

    return [browser, os].filter(Boolean).join(' op ');
}

/** "Inloggen met een passkey" (en bevestigen met een passkey). */
function initVerify(root) {
    if (!Passkeys.isSupported()) {
        return;
    }

    root.classList.remove('hidden');
    const button = root.querySelector('[data-passkey-button]');
    const error = root.querySelector('[data-passkey-error]');

    button.addEventListener('click', async () => {
        button.disabled = true;
        error.classList.add('hidden');

        try {
            const response = await Passkeys.verify({
                routes: {
                    options: root.dataset.options,
                    submit: root.dataset.submit,
                },
            });
            window.location.href = response?.redirect ?? '/dashboard';
        } catch (e) {
            showError(
                error,
                e?.message ?? 'Inloggen met een passkey is niet gelukt.',
            );
            button.disabled = false;
        }
    });
}

/** "Passkey toevoegen" op de beveiligingspagina. */
function initRegister(root) {
    if (!Passkeys.isSupported()) {
        root.querySelector('[data-passkey-unsupported]').classList.remove(
            'hidden',
        );

        return;
    }

    root.querySelector('[data-passkey-supported]').classList.remove('hidden');
    const form = root.querySelector('[data-passkey-form]');
    const nameInput = root.querySelector('[data-passkey-name]');
    const error = root.querySelector('[data-passkey-error]');
    nameInput.value = deviceName();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const name = nameInput.value.trim();

        if (!name) {
            return;
        }

        error.classList.add('hidden');

        try {
            await Passkeys.register({ name });
            window.location.reload();
        } catch (e) {
            showError(
                error,
                e?.message ?? 'De passkey kon niet worden toegevoegd.',
            );
            form.querySelectorAll('button').forEach(
                (b) => (b.disabled = false),
            );
        }
    });
}

export function initPasskeys() {
    document.querySelectorAll('[data-passkey="verify"]').forEach(initVerify);
    document
        .querySelectorAll('[data-passkey="register"]')
        .forEach(initRegister);
}
