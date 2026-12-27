<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Question d'entraînement : la réponse et l'explication sont incluses pour que la séance fonctionne
 * hors ligne (feedback immédiat). Le score reste calculé par le serveur à la synchronisation.
 */
class PracticeQuestionResource extends DiagnosticQuestionResource
{
    public function toArray(Request $request): array
    {
        $en = app()->getLocale() === 'en';

        return [
            ...parent::toArray($request),
            'answer' => $this->correctLabel(),
            'explanation' => ($en ? $this->explanation_en : null) ?? $this->explanation_fr,
            'rule' => ($en ? $this->rule_en : null) ?? $this->rule_fr,
        ];
    }
}
