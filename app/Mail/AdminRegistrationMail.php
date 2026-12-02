<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: setting('admin_email_subject') ?: 'New Restaurant Launch Registration - Downtown');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-registration', with: ['registration' => $this->registration]);
    }
}
