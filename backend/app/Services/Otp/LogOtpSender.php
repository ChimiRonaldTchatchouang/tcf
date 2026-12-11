<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

/** N'envoie rien : écrit seulement que l'envoi a eu lieu (sans le code). */
class LogOtpSender implements OtpSender
{
    /** @var list<array{phone:string, message:string}> messages « envoyés », pour les tests */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
        Log::info('OTP envoyé (pilote log)', ['phone_suffix' => substr($phone, -3)]);
    }
}
