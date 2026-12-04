/*
 * Kleine hulpjes voor alle pagina's: uitklapmenu's, het telefoonmenu,
 * meldingen (toasts) en een bevestiging voor knoppen die iets verwijderen.
 */
export function initUi() {
    // Een open uitklapmenu (<details class="dropdown">) sluit bij een klik ernaast.
    document.addEventListener('click', (event) => {
        document.querySelectorAll('details.dropdown[open]').forEach((menu) => {
            if (!menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });
    });

    // data-toggle="#id": klapt een ander element open of dicht.
    document.querySelectorAll('[data-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.toggle);
            target?.classList.toggle('hidden');
            target?.classList.toggle('flex');
        });
    });

    // De melding verdwijnt na 5 seconden of met het kruisje.
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const hide = () => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        };
        toast
            .querySelector('[data-toast-close]')
            ?.addEventListener('click', hide);
        setTimeout(hide, 5000);
    });

    // <form data-confirm="Weet je het zeker?">: eerst bevestigen.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Knoppen niet twee keer laten versturen.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            // Pas na de andere scripts kijken: die kunnen het versturen nog tegenhouden.
            setTimeout(() => {
                if (!event.defaultPrevented) {
                    form.querySelectorAll('button[type="submit"]').forEach(
                        (b) => (b.disabled = true),
                    );
                }
            });
        });
    });

    // Wachtwoord tonen/verbergen: <button data-password-toggle> naast een veld.
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button
                .querySelector('[data-eye]')
                ?.classList.toggle('hidden', show);
            button
                .querySelector('[data-eye-off]')
                ?.classList.toggle('hidden', !show);
        });
    });

    // Tekst kopiëren: <button data-copy="tekst">.
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            await navigator.clipboard.writeText(button.dataset.copy);
            const old = button.title;
            button.title = 'Gekopieerd!';
            setTimeout(() => (button.title = old), 1500);
        });
    });
}

/*
 * <div data-show-if="delivered_to=neighbor">: alleen tonen als die keuze
 * aangevinkt is. Velden in een verborgen blok worden uitgezet, zodat ze niet
 * worden meegestuurd en "verplicht" geen probleem geeft.
 */
export function initShowIf() {
    const blocks = document.querySelectorAll('[data-show-if]');

    const update = () => {
        blocks.forEach((block) => {
            const [name, value] = block.dataset.showIf.split('=');
            const checked = document.querySelector(`[name="${name}"]:checked`);
            const visible = checked?.value === value;
            block.classList.toggle('hidden', !visible);
            block
                .querySelectorAll('input, select, textarea')
                .forEach((field) => (field.disabled = !visible));
        });
    };

    document.addEventListener('change', update);
    update();
}

/*
 * <button data-toggle-pair="#a,#b">: wisselt tussen twee blokken (de ene
 * zichtbaar, de andere verborgen), bijvoorbeeld code of herstelcode.
 */
export function initTogglePairs() {
    document.querySelectorAll('[data-toggle-pair]').forEach((button) => {
        button.addEventListener('click', () => {
            const blocks = button.dataset.togglePair
                .split(',')
                .map((s) => document.querySelector(s));
            blocks.forEach((block) => block?.classList.toggle('hidden'));
            blocks
                .find((block) => !block.classList.contains('hidden'))
                ?.querySelector('input:not([type=hidden])')
                ?.focus();
        });
    });
}
