<?php

namespace App\Services\Otp;

/** Envoi d'un code de connexion. Implémentations : LogOtpSender (tests, staging) ; fournisseur SMS ou WhatsApp à choisir. */
interface OtpSender
{
    public function send(string $phone, string $message): void;
}
