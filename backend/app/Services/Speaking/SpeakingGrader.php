<?php

namespace App\Services\Speaking;

use App\Models\EoSubmission;
use App\Services\Writing\GradingFailed;

/** Correction d'une production orale (transcription). Implémentations : Claude et factice. */
interface SpeakingGrader
{
    /**
     * @return array{feedback: array<string, mixed>, model: string, input_tokens: ?int, output_tokens: ?int}
     *
     * @throws GradingFailed
     */
    public function grade(EoSubmission $submission, string $locale): array;
}
