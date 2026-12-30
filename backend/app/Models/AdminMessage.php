<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** E-mail écrit par un admin, à un apprenant ou à un groupe (ADR 0010). */
class AdminMessage extends Model
{
    public const AUDIENCES = ['user', 'all', 'active', 'none', 'expiring', 'expired', 'inactive'];

    public const CTAS = ['none', 'app', 'offer', 'exams'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['recipients' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isBulk(): bool
    {
        return $this->audience !== 'user';
    }
}
