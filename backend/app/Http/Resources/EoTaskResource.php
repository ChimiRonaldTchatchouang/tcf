<?php

namespace App\Http\Resources;

use App\Models\EoTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Tâche d'oral : consigne, temps, répliques de l'examinateur. La fiche de rôle reste côté serveur. */
class EoTaskResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var EoTask $t */
        $t = $this->resource;

        return [
            'ref' => $t->ref,
            'task_no' => $t->task_no,
            'kind' => $t->kind,
            'name' => $t->name_fr,
            'prompt' => $t->prompt_fr,
            'prep_seconds' => $t->prep_seconds,
            'speak_seconds' => $t->speak_seconds,
            'opening' => $t->opening_fr,
            'follow_ups' => $t->follow_ups_json ?? [],
            'level' => $t->cefr_target,
            'useful_expressions' => $t->useful_expressions_json ?? [],
        ];
    }
}
