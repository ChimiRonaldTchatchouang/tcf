<?php

namespace App\Services\Writing;

use App\Jobs\GradeEeSubmission;
use App\Mail\EeGradedMail;
use App\Mail\ScoreMail;
use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Models\ExamAttempt;
use App\Models\NclcBand;
use App\Models\NclcEstimate;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Support\Words;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Dépôt d'une production écrite, suite de sa correction (note, NCLC estimé, e-mail). */
class WritingService
{
    public function __construct(private AccountService $accounts) {}

    /** Corrections restantes aujourd'hui (heure locale), hors copies en échec. */
    public function remainingToday(User $user): int
    {
        $start = now($user->timezone ?: 'Africa/Douala')->startOfDay()->utc();
        $used = $user->eeSubmissions()->where('created_at', '>=', $start)->where('status', '!=', 'failed')
            ->whereIn('context', ['practice'])->count();

        return max(0, (int) config('cap7.ai.daily_limit') - $used);
    }

    public function submit(User $user, EeTask $task, string $text, string $context, ?string $uuid = null, ?ExamAttempt $attempt = null): EeSubmission
    {
        $text = trim($text);
        $submission = EeSubmission::query()->create([
            'uuid' => $uuid ?? (string) Str::uuid(),
            'user_id' => $user->id,
            'ee_task_id' => $task->id,
            'exam_attempt_id' => $attempt?->id,
            'context' => $context,
            'text' => $text,
            'word_count' => Words::count($text),
            'status' => 'queued',
        ]);
        $this->dispatch($submission);

        return $submission;
    }

    public function dispatch(EeSubmission $submission): void
    {
        if ($submission->word_count === 0) {
            // Rien à corriger : 0/20 sans appel à l'IA.
            $this->complete($submission, ['feedback' => null, 'model' => null, 'input_tokens' => null, 'output_tokens' => null], 0);

            return;
        }
        GradeEeSubmission::dispatch($submission->id)->afterCommit();
    }

    /** @param array{feedback: ?array<string, mixed>, model: ?string, input_tokens: ?int, output_tokens: ?int} $result */
    public function complete(EeSubmission $submission, array $result, ?int $score = null): void
    {
        $score ??= (int) $result['feedback']['score_20'];
        $submission->update([
            'status' => 'done',
            'error' => null,
            'score_20' => $score,
            'nclc' => NclcBand::nclcFor('tcf', 'ee', $score),
            'feedback_json' => $result['feedback'],
            'model' => $result['model'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'graded_at' => now(),
        ]);
        $this->after($submission->fresh(['user', 'task']));
    }

    public function fail(EeSubmission $submission, string $reason): void
    {
        $submission->update(['status' => 'failed', 'error' => $reason, 'graded_at' => now()]);
        $this->after($submission->fresh(['user', 'task']));
    }

    private function after(EeSubmission $submission): void
    {
        $user = $submission->user;
        if ($submission->exam_attempt_id) {
            $this->finishAttempt($submission->exam_attempt_id);

            return;
        }
        if ($submission->status !== 'done') {
            return;
        }
        // Le diagnostic et l'entraînement donnent aussi une estimation de l'écrit (plus large qu'un examen blanc).
        $this->estimate($user, $submission->score_20, $submission->context === 'diagnostic' ? 'diagnostic' : 'practice', 3);
        if ($submission->context === 'diagnostic') {
            $this->accounts->regeneratePlan($user);
        }
        Mail::to($user->email)->locale($user->locale)->queue(new EeGradedMail($user, $submission));
    }

    /** Examen blanc d'EE : la note est la moyenne des 3 tâches, une fois toutes corrigées. */
    private function finishAttempt(int $attemptId): void
    {
        $attempt = DB::transaction(function () use ($attemptId) {
            $attempt = ExamAttempt::query()->lockForUpdate()->find($attemptId);
            if (! $attempt || $attempt->score !== null) {
                return null;
            }
            $subs = EeSubmission::query()->where('exam_attempt_id', $attemptId)->get();
            $expected = EeTask::query()->where('exam_session_id', $attempt->exam_session_id)->count();
            if ($subs->count() < $expected || $subs->contains(fn ($s) => ! $s->isFinal())) {
                return null;
            }
            $done = $subs->where('status', 'done');
            if ($done->isEmpty()) {
                return null; // toutes en échec : pas de note
            }
            // Une tâche en échec compte pour 0, comme une tâche non rendue.
            $score = (int) round($done->sum('score_20') / max(3, $subs->count()));
            $attempt->update(['score' => $score, 'nclc' => NclcBand::nclcFor('tcf', 'ee', $score), 'correct' => $done->count()]);

            return $attempt;
        });
        if (! $attempt) {
            return;
        }
        $user = User::query()->find($attempt->user_id);
        $this->estimate($user, $attempt->score, 'exam', 2);
        $this->accounts->regeneratePlan($user);
        Mail::to($user->email)->locale($user->locale)->queue(new ScoreMail($user, $attempt->fresh()));
    }

    private function estimate(User $user, int $score, string $source, int $margin): void
    {
        NclcEstimate::query()->create([
            'user_id' => $user->id,
            'skill_code' => 'ee',
            'source' => $source,
            'score' => $score,
            'score_low' => max(0, $score - $margin),
            'score_high' => min(20, $score + $margin),
            'nclc' => NclcBand::nclcFor('tcf', 'ee', $score),
            'computed_at' => now(),
        ]);
    }
}
