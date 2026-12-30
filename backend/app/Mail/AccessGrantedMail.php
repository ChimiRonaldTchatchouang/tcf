<?php

namespace App\Mail;

use App\Models\Pass;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Accès complet activé par l'admin : durée et première étape conseillée. */
class AccessGrantedMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public Pass $pass)
    {
        $this->recipient = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.access.subject'), replyTo: $this->replyToAddress());
    }

    public function content(): Content
    {
        $tz = $this->user->timezone ?: 'Africa/Douala';

        return new Content(view: 'mail.access', with: [
            ...$this->common(),
            'user' => $this->user,
            'validity' => $this->pass->ends_at
                ? __('mail.access.until', ['date' => $this->pass->ends_at->copy()->setTimezone($tz)->locale(app()->getLocale())->isoFormat('LL')])
                : __('mail.access.unlimited'),
            'examsUrl' => rtrim((string) config('app.url'), '/').'/app/examens',
        ]);
    }
}
