<?php

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Public registration: max 5 submissions per minute and 20 per hour per IP.
        RateLimiter::for('registrations', fn (Request $request) => [
            Limit::perMinute(5)->by('min:'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        ResetPassword::createUrlUsing(fn ($admin, string $token) => route('admin.password.reset', ['token' => $token, 'email' => $admin->getEmailForPasswordReset()]));

        View::composer('*', fn ($view) => $view->with('brandName', setting('restaurant_name')));
    }
}
