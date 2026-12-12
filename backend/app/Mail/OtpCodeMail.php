<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpCodeMail extends Cap7Mail
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.otp.subject', ['code' => $this->code]), replyTo: $this->replyToAddress());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.otp', with: [...$this->common(), 'code' => $this->code]);
    }
}
