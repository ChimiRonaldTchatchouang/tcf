<?php

namespace App\Services\Exam;

use App\Models\Answer;
use App\Models\ExamAttempt;
use App\Models\NclcBand;
use App\Models\NclcEstimate;
use App\Models\Question;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Correction d'un examen blanc : score = somme des points des questions réussies (barème approché,
 * 699 au maximum, 100 au minimum comme le vrai test), puis NCLC via la table IRCC en base.
 */
class ExamGrader
{
    /**
     * @param  list<array{item: string, choice: ?string}>  $answers
     */
    public function grade(User $user, ExamAttempt $attempt, array $answers): ExamAttempt
    {
        return DB::transaction(function () use ($user, $attempt, $answers) {
            $questions = Question::query()->with('choices')->where('exam_session_id', $attempt->exam_session_id)->get();
            $given = collect($answers)->keyBy('item');
            $points = 0;
            $correct = 0;
            $byLevel = [];
            $now = now();

            foreach ($questions as $q) {
                $choice = $given->get($q->ref)['choice'] ?? null;
                $ok = $choice !== null && $choice === $q->correctLabel();
                $points += $ok ? $q->weight : 0;
                $correct += $ok ? 1 : 0;
                $byLevel[$q->cefr_level] ??= ['total' => 0, 'correct' => 0];
                $byLevel[$q->cefr_level]['total']++;
                $byLevel[$q->cefr_level]['correct'] += $ok ? 1 : 0;

                Answer::query()->create([
                    'client_uuid' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'question_id' => $q->id,
                    'exam_attempt_id' => $attempt->id,
                    'context' => 'exam',
                    'choice' => $choice,
                    'is_correct' => $ok,
                    'answered_at' => $now,
                ]);
                if (! $ok) {
                    // Les erreurs de l'examen blanc rejoignent la révision espacée.
                    ReviewItem::query()->updateOrInsert(
                        ['user_id' => $user->id, 'question_id' => $q->id],
                        ['box' => 1, 'due_on' => now($user->timezone ?: 'Africa/Douala')->addDay()->toDateString(), 'last_seen_at' => $now],
                    );
                }
            }

            $score = max(100, min((int) config('cap7.max_score'), $points));
            $nclc = NclcBand::nclcFor('tcf', $attempt->skill_code, $score);
            $attempt->forceFill([
                'submitted_at' => $now,
                // 2 minutes de tolérance réseau après la fin du chrono.
                'late' => $now->gt($attempt->deadline_at->copy()->addMinutes(2)),
                'score' => $score,
                'nclc' => $nclc,
                'correct' => $correct,
                'by_level_json' => $byLevel,
            ])->save();

            NclcEstimate::query()->create([
                'user_id' => $user->id,
                'skill_code' => $attempt->skill_code,
                'source' => 'exam',
                'score' => $score,
                // Une session complète reste une mesure : fourchette de ±25 points.
                'score_low' => max(100, $score - 25),
                'score_high' => min(699, $score + 25),
                'nclc' => $nclc,
                'computed_at' => $now,
            ]);

            return $attempt;
        });
    }
}
