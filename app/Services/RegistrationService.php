<?php

namespace App\Services;

use App\Exceptions\DuplicateRegistrationException;
use App\Models\Registration;
use App\Models\TimeSlot;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(
        private SettingsService $settings,
        private VoucherService $vouchers,
        private EmailService $emails,
    ) {}

    /**
     * Full registration workflow: duplicate check, save + voucher (one transaction),
     * then customer and admin emails. Email failures never lose the registration.
     */
    public function register(array $data): Registration
    {
        $emailNormalized = Registration::normalizeEmail($data['email']);
        $phoneNormalized = Registration::normalizePhone($data['phone_country_code'], $data['phone']);

        $this->guardAgainstDuplicates($emailNormalized, $phoneNormalized);

        if ($data['visiting_time'] === 'not_visiting') {
            $slotId = null;
            $label = $this->settings->get('not_visiting_label');
            $mightNotVisit = true;
        } else {
            $slot = TimeSlot::active()->findOrFail((int) $data['visiting_time']);
            $slotId = $slot->id;
            $label = $slot->label;
            $mightNotVisit = false;
        }

        try {
            $registration = DB::transaction(function () use ($data, $emailNormalized, $phoneNormalized, $slotId, $label, $mightNotVisit) {
                $registration = Registration::create([
                    'full_name' => trim(preg_replace('/\s+/', ' ', $data['full_name'])),
                    'email' => trim($data['email']),
                    'email_normalized' => $emailNormalized,
                    'phone_country_code' => $data['phone_country_code'],
                    'phone' => trim($data['phone']),
                    'phone_normalized' => $phoneNormalized,
                    'visiting_time_slot_id' => $slotId,
                    'visiting_time_label' => $label,
                    'might_not_visit' => $mightNotVisit,
                    'registration_status' => 'new',
                    'consent_at' => now(),
                ]);

                $this->vouchers->issueFor($registration);

                return $registration;
            });
        } catch (QueryException $e) {
            // Unique index hit by a simultaneous request (e.g. double click on a slow connection).
            if (in_array($e->errorInfo[1] ?? null, [1062, 19], true) || str_contains($e->getMessage(), 'UNIQUE')) {
                throw new DuplicateRegistrationException('duplicate');
            }
            throw $e;
        }

        $registration->load('voucher');

        $this->emails->sendCustomerConfirmation($registration);
        $this->emails->sendAdminNotification($registration);

        return $registration->fresh(['voucher']);
    }

    private function guardAgainstDuplicates(string $email, string $phone): void
    {
        if (Registration::where('email_normalized', $email)->exists()) {
            throw new DuplicateRegistrationException('email');
        }
        if (Registration::where('phone_normalized', $phone)->exists()) {
            throw new DuplicateRegistrationException('phone');
        }
    }
}
