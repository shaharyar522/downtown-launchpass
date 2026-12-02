<?php

namespace App\Services;

use App\Mail\AdminRegistrationMail;
use App\Mail\CustomerVoucherMail;
use App\Mail\TestMail;
use App\Models\EmailLog;
use App\Models\Registration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends all application email synchronously over SMTP (no queue worker required,
 * which suits shared hosting) and records every attempt in `email_logs`.
 */
class EmailService
{
    public function __construct(private SettingsService $settings) {}

    /**
     * Apply SMTP details saved in Admin > Email Settings. If no SMTP host has been
     * saved yet, the mailer configured in .env is used instead.
     */
    public function configureMailer(): void
    {
        $host = trim((string) $this->settings->get('smtp_host'));

        if ($host !== '') {
            $encryption = $this->settings->get('smtp_encryption');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => (int) ($this->settings->get('smtp_port') ?: 587),
                'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => $this->settings->get('smtp_username') ?: null,
                'mail.mailers.smtp.password' => $this->settings->get('smtp_password') ?: null,
                'mail.mailers.smtp.timeout' => 20,
            ]);
        }

        $fromAddress = $this->settings->get('mail_from_address') ?: config('mail.from.address');
        $fromName = $this->settings->get('mail_from_name') ?: $this->settings->get('restaurant_name');
        config(['mail.from.address' => $fromAddress, 'mail.from.name' => $fromName]);

        app('mail.manager')->forgetMailers();
    }

    public function sendCustomerConfirmation(Registration $registration): bool
    {
        $registration->loadMissing('voucher');
        $mail = new CustomerVoucherMail($registration);

        $ok = $this->deliver($registration->email, $mail, EmailLog::TYPE_CUSTOMER, $registration->id);

        $registration->update(['customer_email_status' => $ok ? 'sent' : 'failed']);

        if ($ok && $registration->voucher && $registration->voucher->status === 'generated') {
            $registration->voucher->update(['status' => 'sent']);
        }

        return $ok;
    }

    /** Sent once per registration (admin_notified_at guards against duplicates) unless forced. */
    public function sendAdminNotification(Registration $registration, bool $force = false): bool
    {
        if ($registration->admin_notified_at && ! $force) {
            return true;
        }

        $recipients = $this->adminRecipients();
        if ($recipients === []) {
            return false; // No admin email configured yet – can be added later in settings.
        }

        $registration->loadMissing('voucher');
        $ok = true;
        foreach ($recipients as $recipient) {
            $ok = $this->deliver($recipient, new AdminRegistrationMail($registration), EmailLog::TYPE_ADMIN, $registration->id) && $ok;
        }

        if ($ok) {
            $registration->update(['admin_notified_at' => now()]);
        }

        return $ok;
    }

    /** @return array{0: bool, 1: ?string} */
    public function sendTest(string $recipient): array
    {
        $ok = $this->deliver($recipient, new TestMail(), EmailLog::TYPE_TEST, null, $error);

        return [$ok, $error];
    }

    public function adminRecipients(): array
    {
        $raw = (string) $this->settings->get('admin_notification_email');

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', $raw)),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
        ));
    }

    private function deliver(string $to, Mailable $mail, string $type, ?int $registrationId, ?string &$error = null): bool
    {
        $error = null;
        $subject = '';

        try {
            $this->configureMailer();
            $subject = $mail->envelope()->subject ?? '';
            Mail::to($to)->send($mail);
            $status = 'sent';
        } catch (Throwable $e) {
            $status = 'failed';
            $error = $this->cleanError($e->getMessage());
            Log::warning("Email ({$type}) to {$to} failed: {$error}");
        }

        EmailLog::create([
            'registration_id' => $registrationId,
            'recipient' => $to,
            'email_type' => $type,
            'subject' => mb_substr($subject ?: $type, 0, 255),
            'status' => $status,
            'error_message' => $error,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);

        return $status === 'sent';
    }

    /** Never store or show the SMTP password inside error messages. */
    private function cleanError(string $message): string
    {
        $password = (string) $this->settings->get('smtp_password');
        if ($password !== '') {
            $message = str_replace($password, '********', $message);
        }

        return mb_substr($message, 0, 1000);
    }
}
