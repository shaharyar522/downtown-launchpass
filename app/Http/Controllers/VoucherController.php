<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Customer-facing voucher pages, reachable only through signed links. */
class VoucherController extends Controller
{
    public function show(string $code): View
    {
        $voucher = Voucher::with('registration')->where('voucher_code', $code)->firstOrFail();

        return view('public.voucher', ['voucher' => $voucher, 'registration' => $voucher->registration]);
    }

    public function pdf(string $code, PdfService $pdf): Response
    {
        $voucher = Voucher::with('registration')->where('voucher_code', $code)->firstOrFail();

        return $pdf->voucher($voucher)->download('Downtown-Voucher-'.$voucher->voucher_code.'.pdf');
    }
}
