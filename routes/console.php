<?php

use Illuminate\Support\Facades\Schedule;

/*
| Optional scheduled maintenance. On shared hosting add ONE cron job:
|   * * * * * cd /home/USER/launchpass && php artisan schedule:run >> /dev/null 2>&1
| The application works fully without cron; these tasks are housekeeping only.
*/

Schedule::command('vouchers:expire')->dailyAt('00:15');
Schedule::command('emails:retry-failed')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('registrations:purge')->dailyAt('03:00');
