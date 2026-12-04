/*
 * Toont direct de prijs bij het aanmelden van een pakket. Zelfde regel als
 * price_rate::forPackage op de server: het goedkoopste tarief waar het pakket
 * in past. De server bepaalt daarna de echte prijs.
 */
const fields = ['weight_kg', 'length_cm', 'width_cm', 'height_cm'];

function findRate(rates, weight, length, width, height) {
    const longestSide = Math.max(length, width, height);

    return (
        rates
            .filter(
                (r) =>
                    Number(r.max_weight_kg) >= weight &&
                    r.max_size_cm >= longestSide,
            )
            .sort((a, b) => Number(a.price) - Number(b.price))[0] ?? null
    );
}

function formatPrice(price) {
    return Number(price).toLocaleString('nl-NL', {
        style: 'currency',
        currency: 'EUR',
    });
}

export function initPriceCalculator() {
    document.querySelectorAll('[data-price-calculator]').forEach((form) => {
        const rates = JSON.parse(form.dataset.rates);

        const update = () => {
            const values = fields.map(
                (name) => form.querySelector(`[name="${name}"]`)?.value ?? '',
            );
            const filledIn = values.every((v) => v !== '');
            const rate = filledIn
                ? findRate(rates, ...values.map(Number))
                : null;

            form.querySelector('[data-price]').textContent = rate
                ? formatPrice(rate.price)
                : '–';
            form.querySelector('[data-price-too-big]')?.classList.toggle(
                'hidden',
                !filledIn || rate !== null,
            );
            form.querySelector('[data-price-empty]')?.classList.toggle(
                'hidden',
                filledIn,
            );
        };

        form.addEventListener('input', update);
        update();
    });
}
