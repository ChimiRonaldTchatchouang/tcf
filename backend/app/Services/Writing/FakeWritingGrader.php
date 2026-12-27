<?php

namespace App\Services\Writing;

use App\Models\EeTask;

/**
 * Correction factice et déterministe : tests et développement sans clé d'API.
 * La note dépend seulement du respect des bornes de mots. Jamais utilisée en production.
 */
class FakeWritingGrader implements WritingGrader
{
    public function grade(EeTask $task, string $text, int $wordCount, string $locale): array
    {
        if (str_contains($text, '[[echec]]')) {
            throw new GradingFailed('invalid_output');
        }
        $inBounds = $wordCount >= $task->min_words && $wordCount <= $task->max_words;
        $score = $wordCount === 0 ? 0 : ($inBounds ? 11 : 7);
        $c = intdiv($score, 4);

        return [
            'feedback' => Feedback::validate([
                'score_20' => $score,
                'criteria' => array_map(fn ($k) => ['key' => $k, 'score' => min(5, $c + ($k === 'task' && $inBounds ? 1 : 0)), 'comment' => "Correction factice ({$k})."], Feedback::CRITERIA),
                'summary' => 'Correction factice : branche une clé d’API pour une vraie correction.',
                'strengths' => ['Texte remis.'],
                'annotations' => [['excerpt' => mb_substr($text, 0, 30), 'problem' => 'Exemple de remarque.', 'correction' => mb_substr($text, 0, 30), 'rule' => 'Exemple de règle.']],
                'improved_version' => $text,
                'next_steps' => ['Relis tes accords.', 'Varie tes connecteurs.', 'Respecte le nombre de mots.'],
            ]),
            'model' => 'fake',
            'input_tokens' => null,
            'output_tokens' => null,
        ];
    }
}
