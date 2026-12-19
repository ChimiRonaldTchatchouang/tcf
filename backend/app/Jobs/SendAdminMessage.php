<?php

namespace App\Jobs;

use App\Mail\AdminMessageMail;
use App\Models\AdminMessage;
use App\Models\User;
use App\Services\Messages\Audience;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Met en file un e-mail par destinataire, espacés pour rester sous la limite de débit de Resend
 * (cap7.admin.mail_per_second), et note chaque envoi dans email_logs (kind « message_<id> »).
 */
class SendAdminMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public AdminMessage $message) {}

    public function handle(Audience $audience): void
    {
        $perSecond = max(1, (int) config('cap7.admin.mail_per_second', 2));
        $kind = 'message_'.$this->message->id;
        $today = now()->toDateString();
        $i = 0;

        $audience->query($this->message->audience, $this->message->user_id)->orderBy('id')
            ->chunkById(200, function ($users) use (&$i, $perSecond, $kind, $today) {
                foreach ($users as $user) {
                    /** @var User $user */
                    $inserted = DB::table('email_logs')->insertOrIgnore([
                        'user_id' => $user->id, 'kind' => $kind, 'sent_on' => $today, 'created_at' => now(),
                    ]);
                    if ($inserted === 0) {
                        continue; // déjà envoyé (job relancé) : pas de doublon.
                    }
                    Mail::to($user->email)->locale($user->locale ?: 'fr')
                        ->later(now()->addSeconds(intdiv($i++, $perSecond)), new AdminMessageMail($this->message, $user));
                }
            });

        $this->message->forceFill(['recipients' => $i])->save();
    }
}
