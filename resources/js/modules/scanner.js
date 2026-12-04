/*
 * QR-code scannen met de camera. Is er een code gevonden, dan vullen we die
 * in het formulier in en versturen we het, net alsof hij is ingetypt.
 */
import jsQR from 'jsqr';

// Alleen Chrome op Android heeft BarcodeDetector ingebouwd; anders gebruiken we jsQR.
function nativeDetector() {
    try {
        return window.BarcodeDetector
            ? new window.BarcodeDetector({ formats: ['qr_code'] })
            : null;
    } catch {
        return null;
    }
}

/** Leest een QR-code uit het camerabeeld, of geeft null als er (nog) geen in beeld is. */
async function readQrCode(video, canvas, detector) {
    if (video.readyState < video.HAVE_ENOUGH_DATA || video.videoWidth === 0) {
        return null;
    }

    if (detector) {
        const codes = await detector.detect(video).catch(() => []);

        return codes[0]?.rawValue ?? null;
    }

    // Verkleinen tot max. 640 px breed: snel genoeg en scherp genoeg voor een verzendlabel.
    const scale = Math.min(1, 640 / video.videoWidth);
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);

    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    const image = context.getImageData(0, 0, canvas.width, canvas.height);

    return jsQR(image.data, image.width, image.height)?.data ?? null;
}

function cameraErrorMessage(error) {
    switch (error?.name) {
        case 'NotAllowedError':
            return 'Je hebt geen toestemming gegeven voor de camera. Sta de camera toe in je browser en probeer het opnieuw.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'Er is geen camera gevonden op dit apparaat.';
        case 'NotReadableError':
            return 'De camera wordt al door een ander programma gebruikt.';
        default:
            return 'De camera kon niet worden gestart. Typ de code in.';
    }
}

export function initScanner() {
    const root = document.querySelector('[data-qr-scanner]');
    const view = root.querySelector('[data-camera-view]');
    const video = view.querySelector('video');
    const canvas = root.querySelector('canvas');
    const button = root.querySelector('[data-camera-button]');
    const errorText = root.querySelector('[data-camera-error]');
    const form = root.querySelector('[data-scan-form]');

    // De camera werkt alleen via https of op localhost (eis van de browser).
    if (!window.isSecureContext) {
        root.querySelector('[data-camera-insecure]').classList.remove('hidden');

        return;
    }

    if (typeof navigator.mediaDevices?.getUserMedia !== 'function') {
        root.querySelector('[data-camera-unsupported]').classList.remove(
            'hidden',
        );

        return;
    }

    button.classList.remove('hidden');

    let stream = null;
    let stopped = true;

    const setButton = (on) => {
        button.querySelector('[data-camera-on]').classList.toggle('hidden', on);
        button
            .querySelector('[data-camera-off]')
            .classList.toggle('hidden', !on);
        button.querySelector('[data-camera-label]').textContent = on
            ? 'Camera stoppen'
            : 'Scannen met camera';
        button.classList.toggle('btn-primary', !on);
        button.classList.toggle('btn-outline', on);
        view.classList.toggle('hidden', !on);
    };

    const stop = () => {
        stopped = true;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        setButton(false);
    };

    const scanFrame = async () => {
        if (stopped) {
            return;
        }

        const code = await readQrCode(video, canvas, detector);

        if (code && !stopped) {
            navigator.vibrate?.(100);
            stop();
            form.querySelector('[name="code"]').value = code;
            form.requestSubmit();

            return;
        }

        requestAnimationFrame(scanFrame);
    };

    const detector = nativeDetector();

    button.addEventListener('click', async () => {
        if (!stopped) {
            stop();

            return;
        }

        errorText.classList.add('hidden');
        stopped = false;
        setButton(true);

        try {
            // "environment" = de camera aan de achterkant van een telefoon.
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
            });
            video.srcObject = stream;
            await video.play();
            void scanFrame();
        } catch (error) {
            stop();
            errorText.textContent = cameraErrorMessage(error);
            errorText.classList.remove('hidden');
        }
    });
}
