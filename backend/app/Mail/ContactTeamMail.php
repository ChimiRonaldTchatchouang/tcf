<?php

namespace App\Mail;

use App\Models\ContactRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Alerte à l'équipe : nouvelle demande (preuve de paiement, question, contact WhatsApp). */
class ContactTeamMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public ContactRequest $request) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.contact.team_subject', ['kind' => __('mail.contact.kinds.'.$this->request->kind), 'name' => $this->request->name]),
            replyTo: $this->request->email ? [new Address($this->request->email, $this->request->name)] : [],
        );
    }

    public function content(): Content
    {
        $r = $this->request;

        return new Content(view: 'mail.contact-team', with: [
            ...$this->common(),
            'request' => $r,
            'rows' => array_filter([
                'name' => $r->name, 'email' => $r->email, 'phone' => $r->phone, 'payer_phone' => $r->payer_phone,
                'transaction_ref' => $r->transaction_ref, 'amount_xaf' => $r->amount_xaf, 'message' => $r->message,
                'proof' => $r->proof_path ? '✓' : null,
            ], fn ($v) => $v !== null && $v !== ''),
            'account' => $r->user?->email,
            'adminUrl' => rtrim((string) config('app.url'), '/').'/app/admin/demandes',
        ]);
    }
}
