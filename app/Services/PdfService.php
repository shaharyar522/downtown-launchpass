<?php

namespace App\Services;

use App\Models\Voucher;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfService
{
    public function __construct(private QrCodeService $qr) {}

    public function voucher(Voucher $voucher): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('pdf.voucher', [
            'voucher' => $voucher,
            'registration' => $voucher->registration,
            'logo' => $this->imageDataUri(setting('logo_path')),
        ])->setPaper([0, 0, 595.28, 315]); // ticket-sized page
    }

    public function qrPoster(): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('pdf.qr', [
            'svg' => 'data:image/svg+xml;base64,'.base64_encode($this->qr->svg($this->qr->permanentUrl(), 600)),
            'url' => $this->qr->permanentUrl(),
            'logo' => $this->imageDataUri(setting('logo_path')),
        ])->setPaper('a4', 'portrait');
    }

    /** Embed local images as data URIs so DomPDF never needs remote fetching. */
    private function imageDataUri(?string $relative): ?string
    {
        if (! $relative) {
            return null;
        }
        $path = public_path($relative);
        if (! is_file($path)) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';
        // DomPDF needs the GD extension for PNG transparency; JPEG works everywhere.
        if ($mime === 'image/png' && ! extension_loaded('gd')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }
}
