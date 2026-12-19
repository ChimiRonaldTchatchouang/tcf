<?php

namespace App\Services\Writing;

use RuntimeException;

/**
 * Correction impossible. $reason est un code court, stocké et traduit côté app :
 * unavailable (pas de clé, service injoignable), refused, invalid_output, truncated.
 * $retryable : le job peut réessayer (panne passagère).
 */
class GradingFailed extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly bool $retryable = false, ?\Throwable $previous = null)
    {
        parent::__construct("Correction EE impossible : {$reason}", 0, $previous);
    }
}
