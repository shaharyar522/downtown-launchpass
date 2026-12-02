<?php

namespace App\Http\Requests;

use App\Models\TimeSlot;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => is_string($this->full_name) ? trim($this->full_name) : $this->full_name,
            'email' => is_string($this->email) ? trim($this->email) : $this->email,
            'phone' => is_string($this->phone) ? trim($this->phone) : $this->phone,
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\pL\pM][\pL\pM\s'’.\-]*$/u"],
            'email' => ['required', 'string', 'max:255', 'email:rfc,strict'],
            'phone_country_code' => ['required', Rule::in(array_keys(config('launchpass.country_codes')))],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9\s\-\(\)\+]+$/', function (string $attr, $value, Closure $fail) {
                $digits = strlen(preg_replace('/\D+/', '', (string) $value));
                if ($digits < 6 || $digits > 15) {
                    $fail('Please enter a valid phone number.');
                }
            }],
            'visiting_time' => ['required', 'string', function (string $attr, $value, Closure $fail) {
                if ($value === 'not_visiting') {
                    if (! setting_bool('not_visiting_enabled')) {
                        $fail('Please choose an expected visiting time.');
                    }

                    return;
                }
                if (! ctype_digit((string) $value) || ! TimeSlot::active()->whereKey((int) $value)->exists()) {
                    $fail('This time slot is no longer available. Please choose another time.');
                }
            }],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'], // honeypot – must stay empty
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'Please enter your name using letters only.',
            'email.email' => 'Please enter a valid email address.',
            'phone.regex' => 'Phone numbers may only contain digits, spaces, brackets, dashes and +.',
            'consent.accepted' => 'Please confirm you agree to the privacy policy so we can send your voucher.',
            'website.max' => 'Unable to submit the form.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'full name',
            'phone_country_code' => 'country code',
            'visiting_time' => 'expected visiting time',
        ];
    }
}
