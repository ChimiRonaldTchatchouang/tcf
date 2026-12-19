<?php

namespace App\Mail;

use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Note d'un examen blanc : score, NCLC estimé, écart à l'objectif, prochaine étape. */
class ScoreMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public ExamAttempt $attempt)
    {
        $this->recipient = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.score.subject', [
                'skill' => strtoupper($this->attempt->skill_code),
                'nclc' => $this->attempt->nclc ?? __('mail.plan.below4'),
            ]),
            replyTo: $this->replyToAddress(),
        );
    }

    public function content(): Content
    {
        $a = $this->attempt;
        $gap = $a->nclc === null ? null : $this->user->target_nclc - $a->nclc;

        return new Content(view: 'mail.score', with: [
            ...$this->common(),
            'user' => $this->user,
            'skill' => __('mail.skills.'.$a->skill_code),
            'attempt' => $a,
            'max' => in_array($a->skill_code, ['ee', 'eo'], true) ? 20 : config('cap7.max_score'),
            'nclc' => $a->nclc ?? __('mail.plan.below4'),
            'verdict' => $gap === null ? __('mail.score.below')
                : ($gap <= 0 ? __('mail.score.reached', ['target' => $this->user->target_nclc])
                : trans_choice('mail.score.gap', $gap, ['count' => $gap, 'target' => $this->user->target_nclc])),
            'resultUrl' => rtrim((string) config('app.url'), '/').'/app/examens/resultat/'.$a->uuid,
            'cta' => in_array($a->skill_code, ['ee', 'eo'], true) ? __('mail.ee.cta') : __('mail.score.cta'),
            'levels' => collect($a->by_level_json ?? [])->sortKeys()->all(),
        ]);
    }
}
