<?php

namespace App\Services\Speaking;

use App\Models\EoSubmission;
use App\Services\Ai\ClaudeClient;
use App\Services\Writing\Feedback;

class ClaudeSpeakingGrader implements SpeakingGrader
{
    public function __construct(private ClaudeClient $claude) {}

    public function grade(EoSubmission $submission, string $locale): array
    {
        $r = $this->claude->json(
            SpeakingPrompt::graderSystem(),
            SpeakingPrompt::graderUser($submission, $locale),
            Feedback::schema(Feedback::SPEAKING_CRITERIA),
        );

        return [
            'feedback' => Feedback::validate($r['data'], Feedback::SPEAKING_CRITERIA),
            'model' => $r['model'],
            'input_tokens' => $r['input_tokens'],
            'output_tokens' => $r['output_tokens'],
        ];
    }
}
