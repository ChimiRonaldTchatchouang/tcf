<?php

namespace App\Services\Writing;

use App\Models\EeTask;

/**
 * Correction d'une production écrite. Implémentations : ClaudeWritingGrader (API Claude) et
 * FakeWritingGrader (tests, développement sans clé).
 */
interface WritingGrader
{
    /**
     * @param  string  $locale  langue des commentaires (fr|en) ; la version améliorée reste en français
     * @return array{feedback: array<string, mixed>, model: string, input_tokens: ?int, output_tokens: ?int}
     *
     * @throws GradingFailed
     */
    public function grade(EeTask $task, string $text, int $wordCount, string $locale): array;
}
