<?php

namespace App\Services\Writing;

use App\Models\EeTask;
use App\Services\Ai\ClaudeClient;

/** Correction de l'écrit par l'API Claude : sortie JSON contrainte par schéma puis revalidée. */
class ClaudeWritingGrader implements WritingGrader
{
    public function __construct(private ClaudeClient $claude) {}

    public function grade(EeTask $task, string $text, int $wordCount, string $locale): array
    {
        $r = $this->claude->json(WritingPrompt::system(), WritingPrompt::user($task, $text, $wordCount, $locale), Feedback::schema());

        return [
            'feedback' => Feedback::validate($r['data']),
            'model' => $r['model'],
            'input_tokens' => $r['input_tokens'],
            'output_tokens' => $r['output_tokens'],
        ];
    }
}
