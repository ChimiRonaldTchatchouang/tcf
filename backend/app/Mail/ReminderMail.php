<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Relance après 2 puis 5 jours sans activité, avec un conseil général. */
class ReminderMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public int $stage)
    {
        $this->recipient = $user;
        $this->unsubscribeKind = 'reminders';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.reminder.subject_'.$this->stage, ['name' => $this->user->first_name, 'target' => $this->user->target_nclc]),
            replyTo: $this->replyToAddress(),
        );
    }

    public function content(): Content
    {
        $days = $this->user->exam_date ? max(0, (int) now()->startOfDay()->diffInDays($this->user->exam_date, false)) : 0;

        return new Content(view: 'mail.reminder', with: [
            ...$this->common(),
            'user' => $this->user,
            'intro' => __('mail.reminder.intro_'.$this->stage, ['days' => $days]),
            'tip' => self::tip('general', $this->user->id + $this->stage),
        ]);
    }
}
