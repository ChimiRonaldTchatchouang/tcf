<?php

namespace App\Services\Otp;

/** Numéro au format international E.164 ; +237 (Cameroun) par défaut. */
final class PhoneNumber
{
    public static function normalize(string $raw, string $defaultCountry = '237'): ?string
    {
        $digits = preg_replace('/[\s.\-()]/', '', $raw) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = '+'.substr($digits, 2);
        }
        if (! str_starts_with($digits, '+')) {
            $digits = '+'.$defaultCountry.ltrim($digits, '0');
        }
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $digits)) {
            return null;
        }
        // Cameroun : 9 chiffres, mobiles en 6, fixes en 2.
        if (str_starts_with($digits, '+237') && ! preg_match('/^\+237[26]\d{8}$/', $digits)) {
            return null;
        }

        return $digits;
    }
}
