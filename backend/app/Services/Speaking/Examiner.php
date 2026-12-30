<?php

namespace App\Services\Speaking;

use App\Models\EoTask;
use App\Services\Writing\GradingFailed;

/** L'examinateur de la tâche 2 (interaction) : répond au candidat selon la fiche de rôle. */
interface Examiner
{
    /**
     * @param  list<array{role: string, text: string}>  $turns  échange depuis le début, dernière réplique = candidat
     *
     * @throws GradingFailed
     */
    public function reply(EoTask $task, array $turns): string;
}
