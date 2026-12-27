<?php

namespace App\Console\Commands;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Console\Command;

/** Premier administrateur (ou retrait du rôle) depuis le terminal du serveur. */
class MakeAdmin extends Command
{
    protected $signature = 'cap7:admin {email : adresse d\'un compte existant} {--revoke : retirer le rôle admin}';

    protected $description = 'Donne (ou retire) le rôle administrateur à un compte existant';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $this->error("Aucun compte avec l'adresse {$email}. Crée d'abord le compte dans l'application.");

            return self::FAILURE;
        }
        $revoke = (bool) $this->option('revoke');
        $user->forceFill(['role' => $revoke ? 'learner' : 'admin'])->save();
        AdminAuditLog::query()->create([
            'action' => $revoke ? 'admin.revoked' : 'admin.granted', 'target_type' => 'user', 'target_id' => (string) $user->id,
            'target_label' => $user->email, 'meta' => ['via' => 'console'],
        ]);
        $this->info($revoke ? "{$email} n'est plus administrateur." : "{$email} est administrateur. Espace : /app/admin");

        return self::SUCCESS;
    }
}
