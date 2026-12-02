<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR codes via bacon/bacon-qr-code. SVG uses the library renderer; PNG is written
 * with a tiny pure-PHP encoder so no GD/Imagick extension is required on the host.
 */
class QrCodeService
{
    /** The permanent URL printed in the QR code. It never changes when the destination does. */
    public function permanentUrl(): string
    {
        return route('qr.redirect', ['slug' => config('launchpass.qr_slug')]);
    }

    public function svg(string $text, int $size = 320): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd());

        // Plain ISO-8859-1 (URLs are ASCII) avoids an ECI header that some older scanners reject.
        return (new Writer($renderer))->writeString($text, 'ISO-8859-1', ErrorCorrectionLevel::M());
    }

    public function png(string $text, int $moduleSize = 16, int $quietZone = 4): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), 'ISO-8859-1')->getMatrix();
        $modules = $matrix->getWidth();
        $size = ($modules + 2 * $quietZone) * $moduleSize;

        $raw = '';
        for ($y = 0; $y < $size; $y++) {
            $my = intdiv($y, $moduleSize) - $quietZone;
            $row = "\0"; // filter type: none
            for ($x = 0; $x < $size; $x++) {
                $mx = intdiv($x, $moduleSize) - $quietZone;
                $dark = $mx >= 0 && $my >= 0 && $mx < $modules && $my < $modules && $matrix->get($mx, $my) === 1;
                $row .= $dark ? "\x00" : "\xFF";
            }
            $raw .= $row;
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $size, $size, 8, 0, 0, 0, 0)) // 8-bit greyscale
            .$chunk('IDAT', gzcompress($raw, 9))
            .$chunk('IEND', '');
    }
}
