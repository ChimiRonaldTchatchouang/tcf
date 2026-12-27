<?php

namespace App\Jobs;

use App\Models\EoSubmission;
use App\Services\Speaking\SpeakingGrader;
use App\Services\Speaking\SpeakingService;
use App\Services\Writing\GradingFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Correction d'une prise de parole (transcription), sur la file `database` comme l'écrit. */
class GradeEoSubmission implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 200;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $submissionId) {}

    public function handle(SpeakingGrader $grader, SpeakingService $speaking): void
    {
        $submission = EoSubmission::query()->with(['task', 'user'])->find($this->submissionId);
        if (! $submission || $submission->isFinal()) {
            return;
        }
        if (! $submission->task) {
            $speaking->fail($submission, 'invalid_output');

            return;
        }

        $submission->update(['status' => 'grading']);
        try {
            $result = $grader->grade($submission, $submission->user->locale ?: 'fr');
        } catch (GradingFailed $e) {
            if ($e->retryable && $this->attempts() < $this->tries) {
                $submission->update(['status' => 'queued']);
                $this->release($this->backoff[$this->attempts() - 1] ?? 120);

                return;
            }
            $speaking->fail($submission, $e->reason);

            return;
        }

        $speaking->complete($submission, $result);
    }

    public function failed(?Throwable $e): void
    {
        $submission = EoSubmission::query()->find($this->submissionId);
        if ($submission && ! $submission->isFinal()) {
            app(SpeakingService::class)->fail($submission, 'unavailable');
        }
    }
}
