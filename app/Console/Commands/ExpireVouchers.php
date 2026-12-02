<?php

namespace App\Console\Commands;

use App\Models\Voucher;
use Illuminate\Console\Command;

class ExpireVouchers extends Command
{
    protected $signature = 'vouchers:expire';

    protected $description = 'Mark generated/sent vouchers whose expiry date has passed as expired';

    public function handle(): int
    {
        $count = Voucher::whereIn('status', ['generated', 'sent'])
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', now(setting('timezone'))->toDateString())
            ->update(['status' => 'expired']);

        $this->info("{$count} voucher(s) marked as expired.");

        return self::SUCCESS;
    }
}
