<?php

namespace App\Console\Commands;

use App\Mail\DailyMail;
use App\Mail\ReminderMail;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * E-mails automatiques, lancé toutes les 15 minutes par le cron : à partir de l'heure du matin locale,
 * e-mail du jour (ou relance après 2 et 5 jours sans activité). Rejouable : email_logs empêche les doublons.
 */
class SendScheduledEmails extends Command
{
    protected $signature = 'cap7:emails';

    protected $description = 'Envoie les e-mails quotidiens et les relances dus à cette heure';

    public function handle(): int
    {
        $sent = ['daily' => 0, 'reminder' => 0];

        User::query()
            ->where('status', 'active') // jamais d'e-mail automatique à un compte suspendu
            ->whereNotNull('email')
            ->whereNotNull('exam_date')
            ->with(['settings', 'activePlan'])
            ->chunkById(200, function ($users) use (&$sent) {
                foreach ($users as $user) {
                    $kind = $this->due($user);
                    if ($kind && $this->send($user, $kind)) {
                        $sent[str_starts_with($kind['kind'], 'reminder') ? 'reminder' : 'daily']++;
                    }
                }
            });

        $this->info("E-mails mis en file : {$sent['daily']} quotidien(s), {$sent['reminder']} relance(s).");

        return self::SUCCESS;
    }

    /** @return array{kind: string, date: string, mail: DailyMail|ReminderMail}|null */
    private function due(User $user): ?array
    {
        $now = CarbonImmutable::now($user->timezone ?: 'Africa/Douala');
        $today = $now->toDateString();
        if ($now->hour < (int) config('cap7.mail.daily_hour') || ! $user->activePlan || $user->exam_date->toDateString() <= $today) {
            return null;
        }

        $lastActive = CarbonImmutable::parse($user->last_active_at ?? $user->created_at)->setTimezone($now->timezone)->startOfDay();
        $inactive = (int) $lastActive->diffInDays($now->startOfDay());
        $settings = $user->settings;

        if (in_array($inactive, config('cap7.mail.reminder_days'), true)) {
            if (! ($settings->email_reminders ?? true)) {
                return null;
            }
            // Une relance de chaque palier par période d'inactivité.
            $kind = 'reminder_'.$inactive;
            $already = DB::table('email_logs')->where('user_id', $user->id)->where('kind', $kind)
                ->where('sent_on', '>=', $lastActive->toDateString())->exists();

            return $already ? null : ['kind' => $kind, 'date' => $today, 'mail' => new ReminderMail($user, $inactive)];
        }

        // Après une semaine sans venir, on arrête l'e-mail quotidien (il reprend au retour).
        if ($inactive >= 7 || ! ($settings->email_daily ?? true)) {
            return null;
        }

        return ['kind' => 'daily', 'date' => $today, 'mail' => new DailyMail($user, $today)];
    }

    /** @param  array{kind: string, date: string, mail: DailyMail|ReminderMail}  $due */
    private function send(User $user, array $due): bool
    {
        $inserted = DB::table('email_logs')->insertOrIgnore([
            'user_id' => $user->id, 'kind' => $due['kind'], 'sent_on' => $due['date'], 'created_at' => now(),
        ]);
        if ($inserted === 0) {
            return false;
        }
        Mail::to($user->email)->locale($user->locale)->queue($due['mail']);

        return true;
    }
}
