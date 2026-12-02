<?php

namespace App\Http\Controllers;

use App\Exceptions\DuplicateRegistrationException;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Registration;
use App\Models\TimeSlot;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        if (! setting_bool('registration_open')) {
            return view('public.closed');
        }

        return view('public.register', [
            'slots' => TimeSlot::active()->ordered()->get(),
            'submissionToken' => Str::random(40),
        ]);
    }

    public function store(StoreRegistrationRequest $request, RegistrationService $service): RedirectResponse
    {
        if (! setting_bool('registration_open')) {
            return redirect()->route('register');
        }

        // Double-click / browser resubmit of a form that already succeeded: show the same result.
        $token = (string) $request->input('submission_token');
        if ($token !== '' && hash_equals((string) session('completed_submission_token'), $token)) {
            return redirect()->route('register.success');
        }

        // Serialise concurrent submissions for the same email address.
        $lock = Cache::lock('registration:'.sha1(Registration::normalizeEmail($request->email)), 20);
        if (! $lock->get()) {
            return back()->withInput()->with('form_error', 'Your registration is already being processed. Please wait a moment.');
        }

        try {
            $registration = $service->register($request->validated());
        } catch (DuplicateRegistrationException $e) {
            return back()->withInput()
                ->withErrors([$e->field() === 'phone' ? 'phone' : 'email' => $e->userMessage()])
                ->with('duplicate', true);
        } finally {
            $lock->release();
        }

        $request->session()->put('completed_submission_token', $token);
        $request->session()->put('registration_success_id', $registration->id);

        return redirect()->route('register.success');
    }

    public function success(): View|RedirectResponse
    {
        $registration = Registration::with('voucher')->find(session('registration_success_id'));

        if (! $registration) {
            return redirect()->route('register');
        }

        return view('public.success', ['registration' => $registration, 'voucher' => $registration->voucher]);
    }
}
