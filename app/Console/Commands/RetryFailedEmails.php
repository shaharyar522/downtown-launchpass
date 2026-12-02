<?php

namespace App\Console\Commands;

use App\Models\Registration;
use App\Services\EmailService;
use Illuminate\Console\Command;

class RetryFailedEmails extends Command
{
    protected $signature = 'emails:retry-failed {--limit=50}';

    protected $description = 'Retry customer voucher emails and admin notifications that failed (re-uses the original voucher code)';

    public function handle(EmailService $emails): int
    {
        $sent = $failed = 0;

        Registration::with('voucher')->where('customer_email_status', 'failed')
            ->where('created_at', '>=', now()->subDays(7))
            ->limit((int) $this->option('limit'))->get()
            ->each(function (Registration $r) use ($emails, &$sent, &$failed) {
                $emails->sendCustomerConfirmation($r) ? $sent++ : $failed++;
            });

        if ($emails->adminRecipients() !== []) {
            Registration::with('voucher')->whereNull('admin_notified_at')
                ->where('created_at', '>=', now()->subDays(2))
                ->limit((int) $this->option('limit'))->get()
                ->each(fn (Registration $r) => $emails->sendAdminNotification($r));
        }

        $this->info("Customer emails: {$sent} sent, {$failed} still failing.");

        return self::SUCCESS;
    }
}
