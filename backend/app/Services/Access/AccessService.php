<?php

namespace App\Services\Access;

use App\Mail\AccessGrantedMail;
use App\Models\ContactRequest;
use App\Models\Pass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Accès complet : activation (prolonge un pass en cours), retrait, e-mail de confirmation. */
class AccessService
{
    public function grant(User $user, ?User $admin = null, ?int $days = null, ?ContactRequest $request = null, ?string $note = null): Pass
    {
        $days ??= (int) config('cap7.offer.days');

        $pass = DB::transaction(function () use ($user, $admin, $days, $request, $note) {
            $current = $user->currentPass();
            // Un pass sans limite reste sans limite ; sinon le nouveau mois s'ajoute à la fin du pass en cours.
            $start = $current?->ends_at && $current->ends_at->isFuture() ? $current->ends_at : now();

            return Pass::query()->create([
                'user_id' => $user->id,
                'plan' => 'unique',
                'amount_xaf' => $request?->amount_xaf ?? (int) config('cap7.offer.price_xaf'),
                'source' => 'manual',
                'starts_at' => $current && $current->ends_at === null ? now() : $start,
                'ends_at' => $days > 0 ? $start->copy()->addDays($days) : null,
                'granted_by' => $admin?->id,
                'contact_request_id' => $request?->id,
                'note' => $note,
            ]);
        });

        Mail::to($user->email)->locale($user->locale ?: 'fr')->queue(new AccessGrantedMail($user, $pass));

        return $pass;
    }

    /** Retire tous les pass en cours (erreur d'activation, remboursement). */
    public function revoke(User $user): int
    {
        return $user->passes()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}
