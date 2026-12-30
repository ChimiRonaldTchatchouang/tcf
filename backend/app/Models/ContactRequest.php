<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message reçu par le site public : question, preuve de paiement ou contact laissé à l'assistant WhatsApp. */
class ContactRequest extends Model
{
    public const KINDS = ['payment', 'question', 'whatsapp'];

    protected $fillable = [
        'kind', 'status', 'name', 'email', 'phone', 'payer_phone', 'transaction_ref', 'amount_xaf', 'message',
        'proof_path', 'user_id', 'handled_by', 'handled_at', 'ip',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime', 'amount_xaf' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
