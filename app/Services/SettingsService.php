<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Key/value application settings stored in MySQL.
 * Defaults come from config/launchpass.php; any value saved by the admin overrides them.
 */
class SettingsService
{
    private const CACHE_KEY = 'launchpass.settings';

    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $stored = [];
            try {
                $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
            } catch (Throwable) {
                // Database not migrated yet (e.g. during installation) – fall back to defaults.
            }
            $this->values = array_merge(config('launchpass.defaults'), $stored);
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? $default;

        if ($value !== null && $value !== '' && in_array($key, config('launchpass.encrypted'), true)) {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return '';
            }
        }

        return $value;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, config('launchpass.encrypted'), true) && $value !== null && $value !== '') {
                $value = Crypt::encryptString($value);
            }
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    /** Replace {placeholders} in admin-editable texts. */
    public function render(string $text, array $vars = []): string
    {
        $vars = array_merge([
            'restaurant' => $this->get('restaurant_name'),
            'opening_date' => opening_date_label(),
        ], $vars);

        foreach ($vars as $k => $v) {
            $text = str_replace('{'.$k.'}', (string) $v, $text);
        }

        return $text;
    }

    public static function tableExists(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (Throwable) {
            return false;
        }
    }
}
