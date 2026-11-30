<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Maakt een QR-code als SVG. Dezelfde bibliotheek wordt al gebruikt voor
 * de QR-code van tweestapsverificatie.
 */
class QrCode
{
    public static function svg(string $text, int $size = 220): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        // De XML-declaratie weghalen, zodat de SVG direct in HTML kan.
        return trim((string) preg_replace('/^<\?xml.*?\?>/', '', $writer->writeString($text)));
    }

    /**
     * De QR-code als data-URI, voor in een <img> (bijvoorbeeld in een PDF).
     */
    public static function dataUri(string $text, int $size = 220): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($text, $size));
    }
}
