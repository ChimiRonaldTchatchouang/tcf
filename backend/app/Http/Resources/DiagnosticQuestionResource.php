<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Question envoyée au candidat : jamais la bonne réponse ni l'explication.
 *
 * @mixin Question
 */
class DiagnosticQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $document = $this->document_json;
        $audio = $this->audio_json;

        return [
            'item' => $this->ref,
            'skill' => $this->skill_code,
            'level' => $this->cefr_level,
            'stem' => $this->stem_fr,
            'document' => $document ? [
                'kind' => $document['kind'] ?? null,
                'title' => $document['title'] ?? null,
                'text' => $document['text'] ?? null,
            ] : null,
            'audio' => $audio ? [
                // Les fichiers audio ne sont pas encore produits : le front lit alors le script en synthèse vocale.
                'url' => null,
                'seconds' => $audio['seconds'] ?? null,
                'context' => $audio['context'] ?? null,
                'script' => collect($audio['script'] ?? [])->map(fn ($line) => [
                    'voice' => $line['voix'] ?? 'N',
                    'text' => $line['texte'] ?? '',
                ])->values(),
            ] : null,
            'choices' => $this->choices->map(fn ($c) => ['label' => $c->label, 'text' => $c->text])->values(),
        ];
    }
}
