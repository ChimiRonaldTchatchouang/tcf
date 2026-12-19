<?php

namespace App\Support;

class Words
{
    /** Même règle que le front (frontend/src/lib/words.ts) : tout groupe séparé par des espaces et contenant une lettre ou un chiffre. */
    public static function count(string $text): int
    {
        $tokens = preg_split('/\s+/u', trim($text)) ?: [];

        return count(array_filter($tokens, fn ($t) => preg_match('/[\p{L}\p{N}]/u', $t) === 1));
    }
}
