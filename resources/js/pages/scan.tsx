import { Head, useForm } from '@inertiajs/react';
import jsQR from 'jsqr';
import { Camera, CameraOff, Keyboard, ScanLine } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    title: string;
    description: string;
    action: string;
};

// Chrome op Android heeft een ingebouwde QR-lezer (BarcodeDetector). Andere
// browsers (Chrome op Windows, Safari op iPhone, Firefox) niet: daar lezen we
// de QR-code zelf uit het camerabeeld met de bibliotheek jsQR.
type Detector = {
    detect: (source: HTMLVideoElement) => Promise<{ rawValue: string }[]>;
};
type DetectorConstructor = new (options: { formats: string[] }) => Detector;

function nativeDetector(): Detector | null {
    const Native = (
        window as unknown as { BarcodeDetector?: DetectorConstructor }
    ).BarcodeDetector;

    try {
        return Native ? new Native({ formats: ['qr_code'] }) : null;
    } catch {
        return null;
    }
}

/**
 * Leest een QR-code uit het huidige camerabeeld. Geeft de inhoud terug, of
 * null als er (nog) geen QR-code in beeld is.
 */
async function readQrCode(
    video: HTMLVideoElement,
    canvas: HTMLCanvasElement,
    detector: Detector | null,
): Promise<string | null> {
    if (video.readyState < video.HAVE_ENOUGH_DATA || video.videoWidth === 0) {
        return null;
    }

    if (detector) {
        const codes = await detector.detect(video).catch(() => []);

        return codes[0]?.rawValue ?? null;
    }

    // Het beeld verkleinen tot max. 640 px breed: dat is snel genoeg en
    // scherp genoeg om een QR-code op een verzendlabel te lezen.
    const scale = Math.min(1, 640 / video.videoWidth);
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);

    const context = canvas.getContext('2d', { willReadFrequently: true });

    if (!context) {
        return null;
    }

    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    const image = context.getImageData(0, 0, canvas.width, canvas.height);

    return jsQR(image.data, image.width, image.height)?.data ?? null;
}

function cameraErrorMessage(error: unknown): string {
    const name = error instanceof DOMException ? error.name : '';

    if (name === 'NotAllowedError') {
        return 'Je hebt geen toestemming gegeven voor de camera. Sta de camera toe in je browser en probeer het opnieuw.';
    }

    if (name === 'NotFoundError' || name === 'OverconstrainedError') {
        return 'Er is geen camera gevonden op dit apparaat.';
    }

    if (name === 'NotReadableError') {
        return 'De camera wordt al door een ander programma gebruikt.';
    }

    return 'De camera kon niet worden gestart. Typ de code in.';
}

/**
 * Scanpagina voor het distributiecentrum en de koerier.
 *
 * - Met de camera van de telefoon of laptop: de QR-code wordt automatisch
 *   gelezen zodra hij in beeld is.
 * - Een handscanner werkt als toetsenbord: hij typt de inhoud van de
 *   QR-code in het veld en drukt op Enter.
 * - Werkt geen van beide, dan typ je de trackingcode met de hand in.
 */
export default function Scan({ title, description, action }: Props) {
    const form = useForm({ code: '' });
    const inputRef = useRef<HTMLInputElement>(null);
    const videoRef = useRef<HTMLVideoElement>(null);
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const [cameraOn, setCameraOn] = useState(false);
    const [cameraError, setCameraError] = useState<string | null>(null);

    // De camera werkt alleen via https of op localhost (eis van de browser).
    const [cameraSupport] = useState<'ok' | 'insecure' | 'unsupported'>(() => {
        if (!window.isSecureContext) {
            return 'insecure';
        }

        return typeof navigator.mediaDevices?.getUserMedia === 'function'
            ? 'ok'
            : 'unsupported';
    });

    const submit = (code?: string) => {
        if (code !== undefined) {
            form.transform(() => ({ code }));
        } else {
            form.transform((data) => data);
        }

        form.post(action, {
            onFinish: () => {
                form.reset();
                inputRef.current?.focus();
            },
        });
    };

    useEffect(() => {
        if (!cameraOn) {
            return;
        }

        const detector = nativeDetector();
        let stream: MediaStream | null = null;
        let frame = 0;
        let busy = false;
        let stopped = false;

        const scanFrame = async () => {
            if (stopped) {
                return;
            }

            const video = videoRef.current;
            const canvas = canvasRef.current;

            if (video && canvas && !busy) {
                busy = true;
                const code = await readQrCode(video, canvas, detector);
                busy = false;

                if (code && !stopped) {
                    stopped = true;
                    navigator.vibrate?.(100);
                    setCameraOn(false);
                    submit(code);

                    return;
                }
            }

            frame = window.requestAnimationFrame(() => void scanFrame());
        };

        navigator.mediaDevices
            // "environment" = de camera aan de achterkant van een telefoon.
            .getUserMedia({ video: { facingMode: { ideal: 'environment' } } })
            .then(async (s) => {
                stream = s;

                if (!videoRef.current || stopped) {
                    s.getTracks().forEach((track) => track.stop());

                    return;
                }

                videoRef.current.srcObject = s;
                await videoRef.current.play();
                void scanFrame();
            })
            .catch((error: unknown) => {
                setCameraError(cameraErrorMessage(error));
                setCameraOn(false);
            });

        return () => {
            stopped = true;
            window.cancelAnimationFrame(frame);
            stream?.getTracks().forEach((track) => track.stop());
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [cameraOn]);

    return (
        <>
            <Head title={title} />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>

                {cameraOn && (
                    <div className="relative overflow-hidden rounded-xl border bg-black">
                        <video
                            ref={videoRef}
                            className="aspect-square w-full object-cover"
                            muted
                            playsInline
                        />
                        {/* Kader waar de QR-code in moet */}
                        <div className="pointer-events-none absolute inset-[15%] rounded-2xl border-4 border-white/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]" />
                        <p className="absolute inset-x-0 bottom-3 text-center text-sm font-medium text-white">
                            Houd de QR-code binnen het kader
                        </p>
                    </div>
                )}
                <canvas ref={canvasRef} className="hidden" />

                {cameraSupport === 'ok' && (
                    <Button
                        type="button"
                        size="lg"
                        onClick={() => {
                            setCameraError(null);
                            setCameraOn(!cameraOn);
                        }}
                        className={
                            cameraOn
                                ? 'h-14 text-base'
                                : 'h-14 bg-[#3753a2] text-base text-white hover:bg-[#2c4485]'
                        }
                        variant={cameraOn ? 'outline' : 'default'}
                    >
                        {cameraOn ? (
                            <CameraOff className="size-5" />
                        ) : (
                            <Camera className="size-5" />
                        )}
                        {cameraOn ? 'Camera stoppen' : 'Scannen met camera'}
                    </Button>
                )}
                {cameraSupport === 'insecure' && (
                    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                        Scannen met de camera kan alleen via een beveiligde
                        verbinding (https) of op localhost. Gebruik een
                        handscanner of typ de code in.
                    </p>
                )}
                {cameraSupport === 'unsupported' && (
                    <p className="rounded-lg bg-muted p-3 text-sm">
                        Deze browser kan de camera niet gebruiken. Gebruik een
                        handscanner of typ de code in.
                    </p>
                )}
                {cameraError && (
                    <p className="text-sm text-red-600">{cameraError}</p>
                )}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        submit();
                    }}
                    className="grid gap-3 rounded-xl border p-6"
                >
                    <Label
                        htmlFor="code"
                        className="flex items-center gap-2 text-base"
                    >
                        <Keyboard className="size-5" />
                        Handscanner of handmatig invoeren
                    </Label>
                    <Input
                        ref={inputRef}
                        id="code"
                        name="code"
                        value={form.data.code}
                        onChange={(e) => form.setData('code', e.target.value)}
                        placeholder="SP123456789012"
                        autoFocus
                        autoComplete="off"
                        autoCapitalize="characters"
                        className="h-14 font-mono text-lg"
                    />
                    <InputError message={form.errors.code} />
                    <Button
                        type="submit"
                        size="lg"
                        variant="outline"
                        disabled={form.processing}
                    >
                        <ScanLine />
                        Pakket zoeken
                    </Button>
                </form>
            </div>
        </>
    );
}

Scan.layout = (props: Props) => ({
    breadcrumbs: [{ title: props.title, href: props.action }],
});
