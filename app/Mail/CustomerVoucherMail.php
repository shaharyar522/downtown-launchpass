<?php

namespace App\Mail;

use App\Models\Registration;
use App\Models\Voucher;
use App\Services\PdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerVoucherMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param Voucher|null $previewVoucher unsaved voucher used by admin previews */
    public function __construct(public Registration $registration, public ?Voucher $previewVoucher = null) {}

    public function voucher(): ?Voucher
    {
        return $this->previewVoucher ?? $this->registration->voucher;
    }

    public function envelope(): Envelope
    {
        $replyTo = setting('contact_email');

        return new Envelope(
            subject: setting('customer_email_subject') ?: 'Your Downtown Launch Discount Voucher!',
            replyTo: filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? [$replyTo] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.customer-voucher', with: [
            'registration' => $this->registration,
            'voucher' => $this->voucher(),
            'isPreview' => $this->previewVoucher !== null,
        ]);
    }

    public function attachments(): array
    {
        $voucher = $this->voucher();
        if (! $voucher || ! $voucher->exists || ! $voucher->showsCard()) {
            return [];
        }

        return [
            Attachment::fromData(fn () => app(PdfService::class)->voucher($voucher)->output(), 'Downtown-Voucher-'.$voucher->voucher_code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
