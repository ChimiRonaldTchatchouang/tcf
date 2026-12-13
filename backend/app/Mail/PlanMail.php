<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Calendar;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;

/** Programme de l'apprenant (bienvenue ou recalcul) : notes du diagnostic, semaines, liens d'agenda, .ics. */
class PlanMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public bool $welcome = true)
    {
        $this->recipient = $user;
    }

    public function envelope(): Envelope
    {
        $date = $this->date($this->user->exam_date?->toDateString());

        return new Envelope(
            subject: match (true) {
                ! $this->welcome => __('mail.plan.subject_updated'),
                $this->user->exam_date === null => __('mail.plan.subject_welcome_nodate'),
                default => __('mail.plan.subject_welcome', ['date' => $date]),
            },
            replyTo: $this->replyToAddress(),
        );
    }

    public function content(): Content
    {
        $user = $this->user;
        $plan = $user->activePlan;
        $estimates = $user->latestEstimates();
        $tz = $user->timezone ?: 'Africa/Douala';
        $events = $plan ? Calendar::events($user, $plan) : [];
        $links = collect($events)->whereIn('key', ['daily', 'exam'])
            ->mapWithKeys(fn ($e) => [$e['key'] => Calendar::googleUrl($e, $tz)])->all();

        $weeks = collect($plan?->schedule_json ?? [])->map(fn ($w) => [
            'line' => __('mail.plan.week_line', [
                'n' => $w['week'],
                'date' => $this->date($w['starts_on'], short: true),
                'phase' => __('mail.phases.'.$w['phase']),
                'skills' => $this->skills($w['focus']),
            ]),
            'mocks' => collect($w['mock_exams'])->map(fn ($m) => __('mail.plan.mock_line', [
                'skill' => strtoupper($m['skill']),
                'date' => $this->date($m['due_on'], short: true),
            ]))->all(),
        ])->all();

        return new Content(view: 'mail.plan', with: [
            ...$this->common(),
            'user' => $user,
            'plan' => $plan,
            'welcome' => $this->welcome,
            'appUrl' => url('/app/accueil'),
            'examDate' => $this->date($user->exam_date?->toDateString()),
            'scores' => collect(['co', 'ce', 'ee'])->mapWithKeys(fn ($s) => [$s => isset($estimates[$s])
                ? ($estimates[$s]->nclc ?? __('mail.plan.below4'))
                : __('mail.plan.unknown')])->all(),
            'eePending' => $user->eeSubmissions()->whereIn('status', ['pending', 'queued', 'grading'])->exists(),
            'weeks' => $weeks,
            'links' => $links,
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $plan = $this->user->activePlan;
        if (! $plan) {
            return [];
        }
        $ics = Calendar::ics($this->user, Calendar::events($this->user, $plan));

        return [Attachment::fromData(fn () => $ics, 'programme-cap7.ics')->withMime('text/calendar')];
    }

    private function date(?string $iso, bool $short = false): string
    {
        if (! $iso) {
            return '';
        }

        return Carbon::parse($iso)->locale($this->user->locale)->isoFormat($short ? 'D MMM' : 'dddd D MMMM YYYY');
    }

    /** @param  list<string>  $skills */
    private function skills(array $skills): string
    {
        return implode(' + ', array_map(fn ($s) => strtoupper($s), $skills));
    }
}
