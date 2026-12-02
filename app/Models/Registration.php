<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    protected $fillable = [
        'full_name', 'email', 'email_normalized', 'phone_country_code', 'phone', 'phone_normalized',
        'visiting_time_slot_id', 'visiting_time_label', 'might_not_visit', 'registration_status',
        'consent_at', 'customer_email_status', 'admin_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'might_not_visit' => 'boolean',
            'consent_at' => 'datetime',
            'admin_notified_at' => 'datetime',
        ];
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class, 'visiting_time_slot_id');
    }

    public function voucher(): HasOne
    {
        return $this->hasOne(Voucher::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest('id');
    }

    /** "+44 7700 900123" – national trunk "0" dropped after the country code. */
    public function getFullPhoneAttribute(): string
    {
        return $this->phone_country_code.' '.ltrim(trim((string) $this->phone), '0');
    }

    public function getStatusLabelAttribute(): string
    {
        return config('launchpass.statuses')[$this->registration_status] ?? ucfirst($this->registration_status);
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Digits only, national leading zero removed, prefixed with the country code: +447700900123 */
    public static function normalizePhone(string $countryCode, string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $digits = ltrim($digits, '0');
        $cc = preg_replace('/\D+/', '', $countryCode);

        // Customer typed the international prefix inside the number field as well.
        if ($cc !== '' && str_starts_with($digits, $cc) && strlen($digits) > 10) {
            $digits = substr($digits, strlen($cc));
        }

        return '+'.$cc.$digits;
    }

    /** Apply admin list filters. Shared by the table and the export so exports respect active filters. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $phoneDigits = preg_replace('/\D+/', '', $search);
            $query->where(function (Builder $q) use ($search, $phoneDigits) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('voucher', fn (Builder $v) => $v->where('voucher_code', 'like', "%{$search}%"));
                if (strlen($phoneDigits) >= 3) {
                    $q->orWhere('phone_normalized', 'like', '%'.ltrim($phoneDigits, '0').'%');
                }
            });
        }

        if (! empty($filters['status']) && array_key_exists($filters['status'], config('launchpass.statuses'))) {
            $query->where('registration_status', $filters['status']);
        }

        if (! empty($filters['slot'])) {
            if ($filters['slot'] === 'not_visiting') {
                $query->where('might_not_visit', true);
            } else {
                $query->where('visiting_time_slot_id', (int) $filters['slot']);
            }
        }

        $tz = setting('timezone');
        if (! empty($filters['date_from']) && strtotime($filters['date_from'])) {
            $query->where('created_at', '>=', \Carbon\Carbon::parse($filters['date_from'], $tz)->startOfDay()->utc());
        }
        if (! empty($filters['date_to']) && strtotime($filters['date_to'])) {
            $query->where('created_at', '<=', \Carbon\Carbon::parse($filters['date_to'], $tz)->endOfDay()->utc());
        }

        return $query;
    }
}
