<?php

namespace App\Services\Otp;

use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    /** Crée et envoie par e-mail un code à 6 chiffres. Renvoie le code (pour l'affichage hors production). */
    public function issue(string $email, string $locale, string $purpose = 'register'): string
    {
        $key = self::key($email, $purpose);
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        OtpCode::query()->where('email', $key)->whereNull('used_at')->delete();
        OtpCode::query()->create([
            'email' => $key,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('cap7.otp.ttl_minutes')),
        ]);

        // Envoi immédiat (pas de file) : l'apprenant attend le code devant l'écran.
        Mail::to($email)->locale($locale)->send(new OtpCodeMail($code, $purpose));

        return $code;
    }

    /** Vérifie et consomme le code. Au-delà du nombre d'essais, le code est invalidé. */
    public function verify(string $email, string $code, string $purpose = 'register'): bool
    {
        $otp = OtpCode::query()
            ->where('email', self::key($email, $purpose))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= (int) config('cap7.otp.max_attempts')) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['used_at' => now()]);

        return true;
    }

    /** Les codes de vérification admin sont rangés à part : ils n'annulent jamais un code d'inscription. */
    private static function key(string $email, string $purpose): string
    {
        return $purpose === 'register' ? $email : $purpose.':'.$email;
    }
}
