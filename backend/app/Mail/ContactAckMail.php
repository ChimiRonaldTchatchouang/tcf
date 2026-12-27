<?php

namespace App\Mail;

use App\Models\ContactRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Accusé de réception envoyé à la personne qui a écrit par le formulaire du site. */
class ContactAckMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public ContactRequest $request) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __($this->request->kind === 'payment' ? 'mail.contact.ack_payment_subject' : 'mail.contact.ack_subject'),
            replyTo: $this->replyToAddress(),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.contact-ack', with: [
            ...$this->common(),
            'request' => $this->request,
            'hasAccount' => $this->request->user_id !== null,
            'accountUrl' => rtrim((string) config('app.url'), '/').'/app/objectif',
        ]);
    }
}
