<?php

namespace App\Jobs;

use App\Models\EeSubmission;
use App\Services\Writing\GradingFailed;
use App\Services\Writing\WritingGrader;
use App\Services\Writing\WritingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Correction d'une production écrite, exécutée par la file `database` (cron, pas de worker permanent).
 * Une panne passagère est réessayée ; une sortie invalide ou un refus passe la copie en `failed`.
 */
class GradeEeSubmission implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Supérieur au délai HTTP de l'appel à l'IA (cap7.ai.timeout). */
    public int $timeout = 200;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $submissionId) {}

    public function handle(WritingGrader $grader, WritingService $writing): void
    {
        $submission = EeSubmission::query()->with(['task', 'user'])->find($this->submissionId);
        if (! $submission || $submission->isFinal()) {
            return;
        }
        if (! $submission->task) {
            $writing->fail($submission, 'invalid_output');

            return;
        }

        $submission->update(['status' => 'grading']);
        try {
            $result = $grader->grade($submission->task, $submission->text, $submission->word_count, $submission->user->locale ?: 'fr');
        } catch (GradingFailed $e) {
            if ($e->retryable && $this->attempts() < $this->tries) {
                $submission->update(['status' => 'queued']);
                $this->release($this->backoff[$this->attempts() - 1] ?? 120);

                return;
            }
            $writing->fail($submission, $e->reason);

            return;
        }

        $writing->complete($submission, $result);
    }

    public function failed(?Throwable $e): void
    {
        $submission = EeSubmission::query()->find($this->submissionId);
        if ($submission && ! $submission->isFinal()) {
            app(WritingService::class)->fail($submission, 'unavailable');
        }
    }
}
