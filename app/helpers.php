<?php

use App\Services\SettingsService;
use Carbon\Carbon;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('setting_bool')) {
    function setting_bool(string $key): bool
    {
        return app(SettingsService::class)->bool($key);
    }
}

if (! function_exists('local_time')) {
    /** Convert a stored (UTC) timestamp to the restaurant timezone. */
    function local_time($date): ?Carbon
    {
        if (! $date) {
            return null;
        }

        return Carbon::parse($date)->setTimezone(setting('timezone') ?: 'Europe/London');
    }
}

if (! function_exists('opening_date_label')) {
    function opening_date_label(string $format = 'l j F Y'): string
    {
        $date = setting('opening_date');

        try {
            return $date ? Carbon::parse($date)->format($format) : 'soon';
        } catch (Throwable) {
            return (string) $date;
        }
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(?string $currency = null): string
    {
        $currency ??= setting('currency', 'GBP');

        return config('launchpass.currencies')[$currency] ?? $currency.' ';
    }
}

if (! function_exists('format_discount')) {
    /** 10% / £5 / £7.50 */
    function format_discount(string $type, $value, ?string $currency = null): string
    {
        $value = (float) $value;
        $num = fmod($value, 1.0) === 0.0 ? number_format($value, 0) : number_format($value, 2);

        return $type === 'percentage' ? $num.'%' : currency_symbol($currency).$num;
    }
}

if (! function_exists('brand_asset')) {
    /** Public URL of an uploaded or bundled brand image. */
    function brand_asset(string $key): string
    {
        $path = setting($key) ?: config('launchpass.defaults.'.$key);

        return asset($path);
    }
}
