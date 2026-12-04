/*
 * Het JavaScript van de site. De pagina's zelf zijn Blade-views; hier staan
 * alleen de kleine interactieve stukjes die zonder JavaScript niet kunnen.
 */
import { initAppearance } from './modules/appearance';
import { initShowIf, initTogglePairs, initUi } from './modules/ui';

initAppearance();
initUi();
initShowIf();
initTogglePairs();

// Onderdelen die maar op een paar pagina's staan, laden we alleen als ze nodig zijn.
if (document.querySelector('[data-price-calculator]')) {
    void import('./modules/price-calculator').then((m) =>
        m.initPriceCalculator(),
    );
}

if (document.querySelector('[data-qr-scanner]')) {
    void import('./modules/scanner').then((m) => m.initScanner());
}

if (document.querySelector('[data-traffic-map]')) {
    void import('./modules/traffic-map').then((m) => m.initTrafficMaps());
}

if (document.querySelector('[data-passkey]')) {
    void import('./modules/passkeys').then((m) => m.initPasskeys());
}

if (document.querySelector('[data-chatbot]')) {
    void import('./modules/chatbot').then((m) => m.initChatbot());
}
