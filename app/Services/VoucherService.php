<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\Voucher;
use Carbon\Carbon;
use RuntimeException;

class VoucherService
{
    /** Unambiguous characters only (no 0/O, 1/I/L) so codes are easy to read out at the till. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private SettingsService $settings) {}

    /** e.g. DT-DEC26-A8K92 — prefix, opening month/year, 5 cryptographically random characters. */
    public function generateCode(): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->settings->get('voucher_prefix', 'DT'))) ?: 'DT';

        try {
            $period = strtoupper(Carbon::parse($this->settings->get('opening_date'))->format('My'));
        } catch (\Throwable) {
            $period = strtoupper(now()->format('My'));
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $random = '';
            for ($i = 0; $i < 5; $i++) {
                $random .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = "{$prefix}-{$period}-{$random}";

            if (! Voucher::where('voucher_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Unable to generate a unique voucher code.');
    }

    /** Current offer from settings — copied onto each voucher at issue time. */
    public function currentTerms(): array
    {
        // By default vouchers are valid until the launch (opening) date.
        $expiry = $this->settings->get('voucher_expiry_mode') === 'custom'
            ? $this->settings->get('voucher_expiry_date')
            : $this->settings->get('opening_date');

        $type = $this->settings->get('discount_type');
        $type = in_array($type, ['percentage', 'fixed', 'free_item'], true) ? $type : 'percentage';

        return [
            'discount_type' => $type,
            // A free item is a 100% discount on that item.
            'discount_value' => $type === 'free_item' ? 100 : (float) $this->settings->get('discount_value'),
            'offer_item' => $type === 'free_item' ? (trim((string) $this->settings->get('free_item_name')) ?: 'Item') : null,
            'currency' => $this->settings->get('currency', 'GBP'),
            'display_format' => $this->settings->get('voucher_format', 'both'),
            'heading' => $this->settings->get('voucher_heading'),
            'discount_description' => $this->settings->get('voucher_description'),
            'instructions' => $this->settings->get('voucher_instructions'),
            'terms' => $this->settings->get('voucher_terms'),
            'expires_at' => $expiry ?: null,
        ];
    }

    /**
     * "Valid until" is campaign-wide: apply the current expiry (launch date or custom date)
     * to every active voucher, including ones already emailed. Redeemed and cancelled
     * vouchers are never touched. Vouchers marked expired come back if the date is extended.
     */
    public function syncActiveExpiry(): int
    {
        $expiry = $this->currentTerms()['expires_at'] ?: null;

        $count = Voucher::whereIn('status', ['generated', 'sent'])->update(['expires_at' => $expiry]);

        $stillValid = $expiry === null || $expiry >= now($this->settings->get('timezone'))->toDateString();
        if ($stillValid) {
            $count += Voucher::where('status', 'expired')->update(['expires_at' => $expiry, 'status' => 'sent']);
        }

        return $count;
    }

    public function issueFor(Registration $registration): ?Voucher
    {
        if (! $this->settings->bool('voucher_enabled')) {
            return null;
        }

        return $registration->voucher()->create(array_merge($this->currentTerms(), [
            'voucher_code' => $this->generateCode(),
            'issued_at' => now(),
            'status' => 'generated',
        ]));
    }

    /**
     * Explicit admin action. Optionally assigns a new code and/or applies the current
     * offer settings. Never happens automatically.
     */
    public function replace(Voucher $voucher, bool $newCode, bool $applyCurrentTerms): Voucher
    {
        $data = [];
        if ($newCode) {
            $data['voucher_code'] = $this->generateCode();
            $data['issued_at'] = now();
            $data['status'] = 'generated';
            $data['redeemed_at'] = null;
        }
        if ($applyCurrentTerms) {
            $data = array_merge($data, $this->currentTerms());
        }

        $voucher->update($data);

        return $voucher->fresh();
    }

    /** Build an unsaved voucher from current settings, for admin previews. */
    public function previewVoucher(?string $format = null): Voucher
    {
        $voucher = new Voucher(array_merge($this->currentTerms(), [
            'voucher_code' => strtoupper(($this->settings->get('voucher_prefix') ?: 'DT').'-'.Carbon::parse($this->settings->get('opening_date'))->format('My').'-A8K92'),
            'issued_at' => now(),
            'status' => 'generated',
        ]));
        if ($format) {
            $voucher->display_format = $format;
        }

        return $voucher;
    }
}
