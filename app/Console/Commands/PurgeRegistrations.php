<?php

namespace App\Console\Commands;

use App\Models\Registration;
use Illuminate\Console\Command;

class PurgeRegistrations extends Command
{
    protected $signature = 'registrations:purge {--dry-run : Only show how many records would be deleted}';

    protected $description = 'Delete registrations older than the data retention period set in General Settings (0 = keep)';

    public function handle(): int
    {
        $days = (int) setting('data_retention_days');
        if ($days <= 0) {
            $this->info('Data retention is disabled (0 days). Nothing deleted.');

            return self::SUCCESS;
        }

        $query = Registration::where('created_at', '<', now()->subDays($days));
        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->info("{$count} registration(s) older than {$days} days would be deleted.");

            return self::SUCCESS;
        }

        $query->each(fn (Registration $r) => $r->delete());
        $this->info("{$count} registration(s) older than {$days} days deleted.");

        return self::SUCCESS;
    }
}
