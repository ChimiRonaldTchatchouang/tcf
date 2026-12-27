<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Vérifie la configuration d'envoi (deploy/configure-mail.sh). */
class TestMail extends Cap7Mail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.test.subject'), replyTo: $this->replyToAddress());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.test', with: $this->common());
    }
}
