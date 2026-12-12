<?php

namespace App\Mail;

use App\Models\EeSubmission;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Note d'une production écrite (entraînement ou diagnostic) : note /20, NCLC estimé, 3 conseils. */
class EeGradedMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public EeSubmission $submission)
    {
        $this->recipient = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.ee.subject', ['score' => $this->submission->score_20]),
            replyTo: $this->replyToAddress(),
        );
    }

    public function content(): Content
    {
        $s = $this->submission;
        $feedback = $s->feedback_json ?? [];

        return new Content(view: 'mail.ee', with: [
            ...$this->common(),
            'user' => $this->user,
            'submission' => $s,
            'taskNo' => $s->task?->task_no,
            'nclc' => $s->nclc ?? __('mail.plan.below4'),
            'summary' => $feedback['summary'] ?? __('mail.ee.empty'),
            'steps' => $feedback['next_steps'] ?? [],
            'resultUrl' => rtrim((string) config('app.url'), '/').'/app/ee/correction/'.$s->uuid,
        ]);
    }
}
