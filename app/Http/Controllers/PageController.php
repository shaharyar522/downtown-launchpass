<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function privacy(): View
    {
        return view('public.page', ['title' => 'Privacy Policy', 'body' => setting('privacy_policy')]);
    }

    public function terms(): View
    {
        return view('public.page', ['title' => 'Terms & Conditions', 'body' => setting('terms_conditions')]);
    }
}
