/*
 * Lichte of donkere weergave. De keuze wordt onthouden in localStorage en in
 * een cookie, zodat de server de juiste kleur al meestuurt.
 */
const media = window.matchMedia('(prefers-color-scheme: dark)');

function current() {
    return localStorage.getItem('appearance') || 'system';
}

function apply(appearance) {
    const dark =
        appearance === 'dark' || (appearance === 'system' && media.matches);
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';

    // Vinkje bij de gekozen optie in het menu en op de instellingenpagina.
    document.querySelectorAll('[data-appearance]').forEach((button) => {
        const active = button.dataset.appearance === appearance;
        button
            .querySelector('[data-appearance-check]')
            ?.classList.toggle('hidden', !active);
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
}

export function setAppearance(appearance) {
    localStorage.setItem('appearance', appearance);
    document.cookie = `appearance=${appearance};path=/;max-age=${365 * 24 * 60 * 60};SameSite=Lax`;
    apply(appearance);
}

export function initAppearance() {
    if (!localStorage.getItem('appearance')) {
        setAppearance('system');
    }

    apply(current());
    media.addEventListener('change', () => apply(current()));

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-appearance]');

        if (button) {
            setAppearance(button.dataset.appearance);
            button.closest('details')?.removeAttribute('open');
        }
    });
}
