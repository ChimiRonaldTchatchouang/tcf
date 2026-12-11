<?php

namespace App\Services\Otp;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function __construct(private readonly OtpSender $sender) {}

    /** Crée et envoie un code à 6 chiffres. Renvoie le code (pour l'affichage hors production). */
    public function issue(string $phone, string $locale): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        OtpCode::query()->where('phone', $phone)->whereNull('used_at')->delete();
        OtpCode::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('cap7.otp.ttl_minutes')),
        ]);

        $this->sender->send($phone, __('auth.otp_message', ['code' => $code], $locale));

        return $code;
    }

    /** Vérifie et consomme le code. Au-delà du nombre d'essais, le code est invalidé. */
    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::query()
            ->where('phone', $phone)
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
}
