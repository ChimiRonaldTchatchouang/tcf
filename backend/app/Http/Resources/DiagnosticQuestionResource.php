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
        $audioUrl = $audio ? self::media($audio['file'] ?? null) : null;
        // Propositions dites seulement à l'oral (CO 1 à 10), comme au vrai test, dès que l'audio existe.
        $hideChoices = $this->choices_spoken && $audioUrl !== null;

        return [
            'item' => $this->ref,
            'skill' => $this->skill_code,
            'level' => $this->cefr_level,
            'stem' => $this->stem_fr,
            'document' => $document ? [
                'kind' => $document['kind'] ?? null,
                'title' => $document['title'] ?? null,
                'text' => $document['text'] ?? null,
                // Illustration (CO 1 à 4) : fichier s'il est publié, sinon sa description lue à l'écran.
                'image' => isset($document['image']) ? [
                    'url' => self::media($document['image']['file'] ?? null),
                    'description' => $document['image']['description'] ?? null,
                ] : null,
            ] : null,
            'audio' => $audio ? [
                'url' => $audioUrl,
                'seconds' => $audio['seconds'] ?? null,
                'context' => $audio['context'] ?? null,
                // Le script n'est envoyé que s'il n'y a pas de fichier : le front le lit alors en synthèse vocale (ADR 0007).
                'script' => $audioUrl ? [] : collect($audio['script'] ?? [])->map(fn ($line) => [
                    'voice' => $line['voix'] ?? 'N',
                    'text' => $line['texte'] ?? '',
                ])->values(),
            ] : null,
            'choices' => $this->choices->map(fn ($c) => ['label' => $c->label, 'text' => $hideChoices ? null : $c->text])->values(),
        ];
    }

    /** URL publique d'un média produit (public/media/…), ou null tant qu'il n'existe pas. */
    public static function media(?string $file): ?string
    {
        if (! $file || str_contains($file, '..') || ! is_file(public_path('media/'.$file))) {
            return null;
        }

        return asset('media/'.$file);
    }
}
