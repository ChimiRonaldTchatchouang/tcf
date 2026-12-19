<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Accès complet d'un candidat : activé par l'admin (paiement manuel) ou, plus tard, par le webhook de paiement. */
class Pass extends Model
{
    protected $fillable = [
        'user_id', 'user_email', 'plan', 'amount_xaf', 'source', 'starts_at', 'ends_at', 'revoked_at', 'granted_by', 'contact_request_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
            'amount_xaf' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<Pass> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
