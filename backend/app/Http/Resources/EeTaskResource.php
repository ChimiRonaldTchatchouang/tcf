<?php

namespace App\Http\Resources;

use App\Models\EeTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Consigne d'une tâche d'écrit. Le corrigé modèle n'est envoyé qu'avec la correction. */
class EeTaskResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var EeTask $t */
        $t = $this->resource;

        return [
            'ref' => $t->ref,
            'task_no' => $t->task_no,
            'genre' => $t->genre,
            'prompt' => $t->prompt_fr,
            'documents' => collect($t->documents_json ?? [])->map(fn ($d) => ['title' => $d['titre'] ?? null, 'text' => $d['texte']])->values(),
            'split_hint' => $t->split_hint_fr,
            'min_words' => $t->min_words,
            'max_words' => $t->max_words,
            'level' => $t->cefr_target,
            'useful_expressions' => $t->useful_expressions_json ?? [],
        ];
    }
}
