<?php

namespace App\Console\Commands;

use App\Mail\TestMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SendTestMail extends Command
{
    protected $signature = 'cap7:mail-test {email}';

    protected $description = 'Envoie un e-mail de test avec la configuration actuelle';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (Validator::make(['email' => $email], ['email' => 'email:rfc'])->fails()) {
            $this->error('Adresse invalide.');

            return self::FAILURE;
        }
        try {
            Mail::to($email)->send(new TestMail);
        } catch (Throwable $e) {
            // Message du fournisseur seulement (domaine non vérifié, clé refusée…), jamais la configuration.
            $this->error('Échec de l’envoi : '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info('Envoyé via « '.config('mail.default').' ».');

        return self::SUCCESS;
    }
}
