<?php

namespace App\Services\Practice;

use App\Models\Answer;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\ReviewItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre les réponses envoyées en lot (souvent après une séance hors ligne). Idempotent : une réponse
 * déjà reçue (même client_uuid) est ignorée. La correction est toujours refaite côté serveur.
 */
class AnswerRecorder
{
    /**
     * @param  list<array{client_uuid: string, item: string, choice: ?string, time_ms?: ?int, answered_at?: ?string, session?: ?string}>  $answers
     * @return array{accepted: int, duplicates: int, unknown: int}
     */
    public function record(User $user, array $answers): array
    {
        $result = ['accepted' => 0, 'duplicates' => 0, 'unknown' => 0];
        $existing = Answer::query()->whereIn('client_uuid', array_column($answers, 'client_uuid'))->pluck('client_uuid')->flip();
        $questions = Question::query()->with('choices')->whereIn('ref', array_column($answers, 'item'))->get()->keyBy('ref');
        $sessions = PracticeSession::query()->where('user_id', $user->id)
            ->whereIn('uuid', array_filter(array_column($answers, 'session')))->get()->keyBy('uuid');

        DB::transaction(function () use ($user, $answers, $existing, $questions, $sessions, &$result) {
            foreach ($answers as $a) {
                if ($existing->has($a['client_uuid'])) {
                    $result['duplicates']++;

                    continue;
                }
                $question = $questions->get($a['item']);
                if (! $question) {
                    $result['unknown']++;

                    continue;
                }
                $correct = $a['choice'] !== null && $a['choice'] === $question->correctLabel();
                $at = isset($a['answered_at']) ? CarbonImmutable::parse($a['answered_at']) : now()->toImmutable();
                // Une date envoyée par le téléphone ne peut pas être dans le futur.
                $at = $at->isFuture() ? now()->toImmutable() : $at;

                $inserted = Answer::query()->insertOrIgnore([
                    'client_uuid' => $a['client_uuid'],
                    'user_id' => $user->id,
                    'question_id' => $question->id,
                    'practice_session_id' => isset($a['session']) ? $sessions->get($a['session'])?->id : null,
                    'context' => 'practice',
                    'choice' => $a['choice'],
                    'is_correct' => $correct,
                    'time_ms' => $a['time_ms'] ?? null,
                    'answered_at' => $at,
                ]);
                if ($inserted === 0) {
                    $result['duplicates']++;

                    continue;
                }
                $this->review($user, $question->id, $correct, $at);
                $result['accepted']++;
            }
        });

        return $result;
    }

    /** Boîtes de Leitner : une erreur renvoie en boîte 1 (revue demain), une réussite fait monter d'une boîte. */
    private function review(User $user, int $questionId, bool $correct, CarbonImmutable $at): void
    {
        $intervals = config('cap7.practice.review_intervals');
        $item = ReviewItem::query()->where('user_id', $user->id)->where('question_id', $questionId)->first();
        $today = CarbonImmutable::parse($at)->setTimezone($user->timezone ?: 'Africa/Douala')->startOfDay();

        if (! $item && $correct) {
            return; // une question réussie du premier coup n'entre pas en révision
        }
        $box = $correct ? min(max(array_keys($intervals)), $item->box + 1) : 1;
        $values = ['box' => $box, 'due_on' => $today->addDays($intervals[$box])->toDateString(), 'last_seen_at' => $at];

        if ($item) {
            ReviewItem::query()->where('user_id', $user->id)->where('question_id', $questionId)->update($values);
        } else {
            ReviewItem::query()->insert(['user_id' => $user->id, 'question_id' => $questionId, ...$values]);
        }
    }
}
