<?php

namespace App\Services\Speaking;

use App\Models\EoSubmission;
use App\Models\EoTask;
use App\Services\Writing\Feedback;
use App\Services\Writing\GradingFailed;

/** Examinateur et correcteur factices : tests et développement sans clé. Jamais en production. */
class FakeSpeaking implements Examiner, SpeakingGrader
{
    public function reply(EoTask $task, array $turns): string
    {
        return 'Bien sûr. '.mb_substr((string) $task->role_card_fr, 0, 80);
    }

    public function grade(EoSubmission $submission, string $locale): array
    {
        if (str_contains($submission->candidateText(), '[[echec]]')) {
            throw new GradingFailed('invalid_output');
        }
        $enough = $submission->speaking_seconds >= $submission->task->speak_seconds / 2;
        $score = $enough ? 11 : 6;

        return [
            'feedback' => Feedback::validate([
                'score_20' => $score,
                'criteria' => array_map(fn ($k) => ['key' => $k, 'score' => intdiv($score, 4), 'comment' => "Correction factice ({$k})."], Feedback::SPEAKING_CRITERIA),
                'summary' => 'Correction factice : branche une clé d’API pour une vraie correction.',
                'strengths' => ['Tu as pris la parole.'],
                'annotations' => [],
                'improved_version' => 'Exemple de réponse.',
                'next_steps' => ['Parle plus longtemps.', 'Varie tes questions.', 'Fais des phrases complètes.'],
            ], Feedback::SPEAKING_CRITERIA),
            'model' => 'fake',
            'input_tokens' => null,
            'output_tokens' => null,
        ];
    }
}
