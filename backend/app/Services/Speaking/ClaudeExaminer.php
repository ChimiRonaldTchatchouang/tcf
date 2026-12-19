<?php

namespace App\Services\Speaking;

use App\Models\EoTask;
use App\Services\Ai\ClaudeClient;

/** Examinateur de l'interaction : effort bas pour répondre vite (réponse lue à voix haute). */
class ClaudeExaminer implements Examiner
{
    public function __construct(private ClaudeClient $claude) {}

    public function reply(EoTask $task, array $turns): string
    {
        $text = $this->claude->text(
            SpeakingPrompt::examinerSystem(),
            SpeakingPrompt::examinerUser($task, $turns),
            (string) config('cap7.ai.examiner_effort'),
            2000,
        );

        return mb_substr(trim($text, " \n\"«»"), 0, 600);
    }
}
