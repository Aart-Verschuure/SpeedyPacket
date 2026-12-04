/*
 * Het JavaScript van de site. De pagina's zelf zijn Blade-views; hier staan
 * alleen de kleine interactieve stukjes die zonder JavaScript niet kunnen.
 */
import { initAppearance } from './modules/appearance';
import { initUi } from './modules/ui';

initAppearance();
initUi();

// Onderdelen die maar op een paar pagina's staan, laden we alleen als ze nodig zijn.
if (document.querySelector('[data-price-calculator]')) {
    import('./modules/price-calculator').then((m) => m.initPriceCalculator());
}

if (document.querySelector('[data-qr-scanner]')) {
    import('./modules/scanner').then((m) => m.initScanner());
}

if (document.querySelector('[data-traffic-map]')) {
    import('./modules/traffic-map').then((m) => m.initTrafficMaps());
}

if (document.querySelector('[data-passkey]')) {
    import('./modules/passkeys').then((m) => m.initPasskeys());
}

if (document.querySelector('[data-chatbot]')) {
    import('./modules/chatbot').then((m) => m.initChatbot());
}
