<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\Registration;
use App\Services\EmailService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmailSettingsController extends Controller
{
    public function __construct(private SettingsService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.email', [
            'logs' => EmailLog::with('registration')->latest('id')->paginate(15),
            'failedCount' => Registration::where('customer_email_status', 'failed')->count(),
            'hasPassword' => setting('smtp_password') !== '',
            'usingEnvMailer' => trim((string) setting('smtp_host')) === '',
            'envMailer' => config('mail.default'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'admin_notification_email' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                foreach (preg_split('/[,;\s]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail("\"{$email}\" is not a valid email address.");
                    }
                }
            }],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            'smtp_host' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'admin_email_subject' => ['required', 'string', 'max:150'],
        ]);

        // Blank password field = keep the stored password (it is never sent back to the browser).
        if (($data['smtp_password'] ?? '') === '') {
            unset($data['smtp_password']);
        }
        if ($request->boolean('clear_smtp_password')) {
            $data['smtp_password'] = '';
        }

        $this->settings->set(array_map(fn ($v) => $v ?? '', $data));

        return back()->with('toast', 'Email settings saved. Use "Send test email" to confirm they work.');
    }

    public function test(Request $request, EmailService $emails): RedirectResponse
    {
        $data = $request->validate(['test_recipient' => ['required', 'email', 'max:255']]);
        [$ok, $error] = $emails->sendTest($data['test_recipient']);

        return back()->with($ok ? 'toast' : 'toast_error', $ok
            ? 'Test email sent to '.$data['test_recipient'].'. Check the inbox (and spam folder).'
            : 'Test email failed: '.$error);
    }

    /** Retries every customer voucher email that previously failed (same voucher codes). */
    public function retryFailed(EmailService $emails): RedirectResponse
    {
        $sent = 0;
        $failed = 0;
        Registration::with('voucher')->where('customer_email_status', 'failed')->each(function (Registration $r) use ($emails, &$sent, &$failed) {
            $emails->sendCustomerConfirmation($r) ? $sent++ : $failed++;
        });

        return back()->with($failed ? 'toast_error' : 'toast', "Retry complete: {$sent} sent, {$failed} still failing.");
    }
}
