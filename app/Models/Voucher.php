<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Voucher extends Model
{
    protected $fillable = [
        'registration_id', 'voucher_code', 'discount_type', 'discount_value', 'offer_item', 'currency', 'display_format',
        'heading', 'discount_description', 'instructions', 'terms', 'issued_at', 'expires_at', 'status', 'redeemed_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'issued_at' => 'datetime',
            'expires_at' => 'date',
            'redeemed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** Display pieces: ['big' => '10%', 'small' => 'OFF', 'label' => '10% OFF', ...] */
    public function getOfferAttribute(): array
    {
        return offer_parts($this->discount_type, $this->discount_value, $this->currency, $this->offer_item);
    }

    /** "10% OFF" / "£5 OFF" / "1 FREE BURGER" */
    public function getDiscountLabelAttribute(): string
    {
        return $this->offer['label'];
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && now(setting('timezone'))->startOfDay()->gt($this->expires_at->copy()->endOfDay());
    }

    /** Status shown to admins: generated/sent vouchers past their expiry date display as expired. */
    public function getEffectiveStatusAttribute(): string
    {
        if (in_array($this->status, ['generated', 'sent'], true) && $this->isExpired()) {
            return 'expired';
        }

        return $this->status;
    }

    public function getStatusLabelAttribute(): string
    {
        return config('launchpass.voucher_statuses')[$this->effective_status] ?? ucfirst($this->effective_status);
    }

    public function showsCard(): bool
    {
        return in_array($this->display_format, ['card', 'both'], true);
    }

    public function showsSimple(): bool
    {
        return in_array($this->display_format, ['simple', 'both'], true);
    }

    /** Tamper-proof public link to the customer's voucher (no login needed, not guessable). */
    public function publicUrl(): string
    {
        return URL::signedRoute('voucher.show', ['code' => $this->voucher_code]);
    }

    public function pdfUrl(): string
    {
        return URL::signedRoute('voucher.pdf', ['code' => $this->voucher_code]);
    }
}
