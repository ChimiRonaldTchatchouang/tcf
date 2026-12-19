<?php

namespace App\Services\Speaking;

use App\Jobs\GradeEoSubmission;
use App\Mail\EeGradedMail;
use App\Mail\ScoreMail;
use App\Models\EoSubmission;
use App\Models\EoTask;
use App\Models\ExamAttempt;
use App\Models\NclcBand;
use App\Models\NclcEstimate;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Support\Words;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Dépôt d'une prise de parole (transcription), suite de sa correction (note, NCLC estimé, e-mail). */
class SpeakingService
{
    public function __construct(private AccountService $accounts) {}

    public function remainingToday(User $user): int
    {
        $start = now($user->timezone ?: 'Africa/Douala')->startOfDay()->utc();
        $used = $user->eoSubmissions()->where('created_at', '>=', $start)->where('status', '!=', 'failed')
            ->where('context', 'practice')->count();

        return max(0, (int) config('cap7.ai.daily_limit_eo') - $used);
    }

    /**
     * @param  list<array{role: string, text: string, seconds?: int|null}>  $turns
     */
    public function submit(User $user, EoTask $task, array $turns, int $speakingSeconds, ?float $confidence, string $context, ?string $uuid = null, ?ExamAttempt $attempt = null): EoSubmission
    {
        $turns = array_values(array_map(fn ($t) => [
            'role' => $t['role'] === 'examiner' ? 'examiner' : 'candidate',
            'text' => trim((string) ($t['text'] ?? '')),
            'seconds' => isset($t['seconds']) ? (int) $t['seconds'] : null,
        ], $turns));
        $words = Words::count(collect($turns)->where('role', 'candidate')->pluck('text')->implode(' '));

        $submission = EoSubmission::query()->create([
            'uuid' => $uuid ?? (string) Str::uuid(),
            'user_id' => $user->id,
            'eo_task_id' => $task->id,
            'exam_attempt_id' => $attempt?->id,
            'context' => $context,
            'turns_json' => $turns,
            'speaking_seconds' => min($speakingSeconds, $task->speak_seconds + 60),
            'word_count' => $words,
            'confidence' => $confidence,
            'status' => 'queued',
        ]);

        if ($words === 0) {
            // Rien n'a été dit (ou rien n'a été entendu) : 0/20 sans appel à l'IA.
            $this->complete($submission, ['feedback' => null, 'model' => null, 'input_tokens' => null, 'output_tokens' => null], 0);
        } else {
            GradeEoSubmission::dispatch($submission->id)->afterCommit();
        }

        return $submission;
    }

    /** @param array{feedback: ?array<string, mixed>, model: ?string, input_tokens: ?int, output_tokens: ?int} $result */
    public function complete(EoSubmission $submission, array $result, ?int $score = null): void
    {
        $score ??= (int) $result['feedback']['score_20'];
        $submission->update([
            'status' => 'done',
            'error' => null,
            'score_20' => $score,
            'nclc' => NclcBand::nclcFor('tcf', 'eo', $score),
            'feedback_json' => $result['feedback'],
            'model' => $result['model'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'graded_at' => now(),
        ]);
        $this->after($submission->fresh(['user', 'task']));
    }

    public function fail(EoSubmission $submission, string $reason): void
    {
        $submission->update(['status' => 'failed', 'error' => $reason, 'graded_at' => now()]);
        $this->after($submission->fresh(['user', 'task']));
    }

    private function after(EoSubmission $submission): void
    {
        if ($submission->exam_attempt_id) {
            $this->finishAttempt($submission->exam_attempt_id);

            return;
        }
        if ($submission->status !== 'done') {
            return;
        }
        $user = $submission->user;
        $this->estimate($user, $submission->score_20, 'practice', 3);
        Mail::to($user->email)->locale($user->locale)->queue(new EeGradedMail($user, $submission, 'eo'));
    }

    /** Examen blanc d'EO : la note est la moyenne des 3 tâches, une fois toutes corrigées. */
    private function finishAttempt(int $attemptId): void
    {
        $attempt = DB::transaction(function () use ($attemptId) {
            $attempt = ExamAttempt::query()->lockForUpdate()->find($attemptId);
            if (! $attempt || $attempt->score !== null) {
                return null;
            }
            $subs = EoSubmission::query()->where('exam_attempt_id', $attemptId)->get();
            $expected = EoTask::query()->where('exam_session_id', $attempt->exam_session_id)->count();
            if ($subs->count() < $expected || $subs->contains(fn ($s) => ! $s->isFinal())) {
                return null;
            }
            $done = $subs->where('status', 'done');
            if ($done->isEmpty()) {
                return null;
            }
            $score = (int) round($done->sum('score_20') / max(3, $subs->count()));
            $attempt->update(['score' => $score, 'nclc' => NclcBand::nclcFor('tcf', 'eo', $score), 'correct' => $done->count()]);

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
            'skill_code' => 'eo',
            'source' => $source,
            'score' => $score,
            'score_low' => max(0, $score - $margin),
            'score_high' => min(20, $score + $margin),
            'nclc' => NclcBand::nclcFor('tcf', 'eo', $score),
            'computed_at' => now(),
        ]);
    }
}
