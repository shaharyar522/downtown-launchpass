<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\SettingsService;
use App\Support\UrlSafety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    public function __construct(private QrCodeService $qr) {}

    public function index(): View
    {
        $url = $this->qr->permanentUrl();

        return view('admin.qr.index', [
            'permanentUrl' => $url,
            'svg' => $this->qr->svg($url, 280),
            'destination' => UrlSafety::resolve(setting('qr_destination')),
        ]);
    }

    public function update(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validate([
            'qr_destination' => ['nullable', 'string', 'max:2000', function ($attr, $value, $fail) {
                if (trim((string) $value) !== '' && ! UrlSafety::isSafe($value)) {
                    $fail('Enter a full web address starting with https:// (or a path on this site such as /register).');
                }
            }],
        ]);

        $settings->set([
            'qr_destination' => trim((string) ($data['qr_destination'] ?? '')),
            'qr_enabled' => $request->boolean('qr_enabled'),
        ]);

        return back()->with('toast', 'QR settings saved. The printed QR code keeps working – no reprint needed.');
    }

    public function png(): Response
    {
        return response($this->qr->png($this->qr->permanentUrl()), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="downtown-launch-qr.png"',
        ]);
    }

    public function pdf(PdfService $pdf): Response
    {
        return $pdf->qrPoster()->download('downtown-launch-qr.pdf');
    }
}
