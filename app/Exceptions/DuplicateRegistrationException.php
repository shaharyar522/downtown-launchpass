<?php

namespace App\Exceptions;

use RuntimeException;

class DuplicateRegistrationException extends RuntimeException
{
    public function field(): string
    {
        return $this->getMessage();
    }

    public function userMessage(): string
    {
        return match ($this->getMessage()) {
            'email' => 'This email address has already been registered. Please check your inbox (and spam folder) for your launch voucher.',
            'phone' => 'This phone number has already been registered. Each person can register once — please check your email for your launch voucher.',
            default => 'It looks like you have already registered. Please check your email for your launch voucher.',
        };
    }
}
