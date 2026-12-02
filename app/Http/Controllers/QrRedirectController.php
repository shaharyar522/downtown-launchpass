<?php

namespace App\Http\Controllers;

use App\Support\UrlSafety;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class QrRedirectController extends Controller
{
    public function __invoke(string $slug): RedirectResponse|Response
    {
        abort_unless($slug === config('launchpass.qr_slug'), 404);

        if (! setting_bool('qr_enabled')) {
            return response()->view('public.qr-unavailable', [], 503);
        }

        $destination = UrlSafety::resolve(setting('qr_destination'));

        // 302 (temporary) on purpose: browsers never cache it, so destination changes apply instantly.
        return redirect()->away($destination, 302)->header('Cache-Control', 'no-store');
    }
}
