<?php

namespace App\Services\Messages;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Destinataires d'un e-mail de l'équipe. Jamais les comptes suspendus ni les admins ; pour un envoi groupé,
 * jamais ceux qui se sont désabonnés des nouvelles (user_settings.email_news = false).
 */
class Audience
{
    /** @return Builder<User> */
    public function query(string $audience, ?int $userId = null): Builder
    {
        $q = User::query()->where('status', 'active')->where('role', 'learner')->whereNotNull('email');
        if ($audience === 'user') {
            return $q->whereKey($userId ?? 0);
        }

        $q->whereNotExists(fn ($s) => $s->from('user_settings')->whereColumn('user_settings.user_id', 'users.id')->where('email_news', false));
        $now = now();
        $current = fn ($p) => $p->whereNull('revoked_at')->where('starts_at', '<=', $now)
            ->where(fn ($e) => $e->whereNull('ends_at')->orWhere('ends_at', '>', $now));

        return match ($audience) {
            'all' => $q,
            'active' => $q->whereHas('passes', $current),
            'none' => $q->whereDoesntHave('passes', fn ($p) => $p->whereNull('revoked_at')),
            // Accès qui se termine sous 7 jours : pas de pass sans limite, pas de pass au-delà.
            'expiring' => $q->whereHas('passes', $current)
                ->whereDoesntHave('passes', fn ($p) => $p->whereNull('revoked_at')->where(fn ($e) => $e->whereNull('ends_at')->orWhere('ends_at', '>', $now->copy()->addDays(7)))),
            'expired' => $q->whereHas('passes', fn ($p) => $p->whereNull('revoked_at'))->whereDoesntHave('passes', $current),
            'inactive' => $q->where(fn ($w) => $w->whereNull('last_active_at')->orWhere('last_active_at', '<', $now->copy()->subDays(7))),
        };
    }
}
