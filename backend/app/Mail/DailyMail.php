<?php

namespace App\Mail;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail du matin : séance du jour, compte à rebours, prochain examen blanc, conseil. */
class DailyMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public User $user, public string $localDate)
    {
        $this->recipient = $user;
        $this->unsubscribeKind = 'daily';
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        $plan = $this->user->activePlan;
        $week = $plan?->weekOn($this->localDate);
        $focus = $week['focus'] ?? ['ce'];
        $day = CarbonImmutable::parse($this->localDate);
        $mock = $plan?->nextMockFrom($this->localDate);

        return [
            'skills' => implode(' + ', array_map(fn ($s) => __('mail.skills.'.$s), $focus)),
            'week' => $week['week'] ?? 1,
            'phase' => __('mail.phases.'.($week['phase'] ?? 'foundations')),
            'daysLeft' => $this->user->exam_date ? (int) $day->diffInDays($this->user->exam_date, false) : null,
            'mock' => $mock ? __('mail.daily.next_mock', [
                'skill' => __('mail.skills.'.$mock['skill']),
                'date' => CarbonImmutable::parse($mock['due_on'])->locale($this->user->locale)->isoFormat('dddd D MMMM'),
            ]) : null,
            // Le conseil suit l'épreuve du jour et change chaque jour.
            'tip' => self::tip($focus[$day->dayOfYear % count($focus)], intdiv($day->dayOfYear, max(1, count($focus)))),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.daily.subject', ['skills' => $this->data()['skills']]), replyTo: $this->replyToAddress());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.daily', with: [...$this->common(), ...$this->data(), 'user' => $this->user]);
    }
}
