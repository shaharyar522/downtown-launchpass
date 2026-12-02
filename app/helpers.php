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

if (! function_exists('offer_parts')) {
    /**
     * Display pieces for an offer.
     *  percentage → big "10%",  small "OFF",    label "10% OFF"
     *  fixed      → big "£5",   small "OFF",    label "£5 OFF"
     *  free_item  → big "FREE", small "BURGER", label "1 FREE BURGER"
     */
    function offer_parts(?string $type, $value, ?string $currency = null, ?string $item = null): array
    {
        if ($type === 'free_item') {
            $item = trim((string) $item) ?: 'Item';
            $upper = mb_strtoupper($item);

            return [
                'big' => 'FREE', 'small' => $upper, 'label' => '1 FREE '.$upper,
                'claim' => 'free '.$item, 'type_label' => 'Free item',
            ];
        }

        $amount = format_discount($type === 'fixed' ? 'fixed' : 'percentage', $value, $currency);

        return [
            'big' => $amount, 'small' => 'OFF', 'label' => $amount.' OFF',
            'claim' => $amount.' off', 'type_label' => $type === 'fixed' ? 'Fixed amount' : 'Percentage',
        ];
    }
}

if (! function_exists('current_offer')) {
    /** The offer currently configured in Voucher Settings (used before a voucher exists). */
    function current_offer(): array
    {
        return offer_parts(setting('discount_type'), setting('discount_value'), setting('currency'), setting('free_item_name'));
    }
}

if (! function_exists('current_voucher_expiry')) {
    /** Y-m-d the vouchers are valid until right now, or null for no expiry. */
    function current_voucher_expiry(): ?string
    {
        $date = setting('voucher_expiry_mode') === 'custom' ? setting('voucher_expiry_date') : setting('opening_date');

        return $date ?: null;
    }
}

if (! function_exists('current_voucher_expiry_label')) {
    function current_voucher_expiry_label(): string
    {
        $date = current_voucher_expiry();

        return $date ? Carbon::parse($date)->format('j F Y') : 'no expiry date';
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
