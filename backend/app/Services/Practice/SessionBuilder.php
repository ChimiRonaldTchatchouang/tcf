<?php

namespace App\Services\Practice;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Compose une séance : d'abord les erreurs à revoir (révision espacée), puis des questions jamais vues,
 * centrées sur le niveau estimé de l'apprenant (un niveau en dessous, le sien, un au-dessus).
 */
class SessionBuilder
{
    /** Épreuves à QCM disponibles en entraînement (EE et EO arrivent avec leur correction). */
    public const SKILLS = ['co', 'ce'];

    public function build(User $user, ?string $skill, string $kind): PracticeSession
    {
        $skill ??= $this->planSkill($user);
        $cfg = config('cap7.practice');
        $count = $cfg['items_by_minutes'][$user->minutes_per_day] ?? 12;

        $due = $this->dueReviews($user, $skill)->take($kind === 'review' ? $count : (int) floor($count * $cfg['review_share']));
        $fresh = $kind === 'review' ? collect() : $this->freshQuestions($user, $skill, $count - $due->count(), $due);
        $ids = $due->merge($fresh)->unique()->values()->all();

        return PracticeSession::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'skill_code' => $skill,
            'kind' => $kind,
            'question_ids' => $ids,
            'total' => count($ids),
            'started_at' => now(),
        ]);
    }

    /** Épreuve du jour selon le plan (la première du focus parmi CO/CE), CE par défaut. */
    public function planSkill(User $user): string
    {
        $week = $user->activePlan?->weekOn($user->localToday());
        $focus = array_values(array_intersect($week['focus'] ?? [], self::SKILLS));
        if (count($focus) > 1) {
            // Alterne d'un jour à l'autre entre les épreuves du focus.
            return $focus[now()->dayOfYear % count($focus)];
        }

        return $focus[0] ?? 'ce';
    }

    /** @return Collection<int, int> identifiants des questions à revoir aujourd'hui */
    public function dueReviews(User $user, string $skill): Collection
    {
        return Question::query()
            ->join('review_items', 'review_items.question_id', '=', 'questions.id')
            ->where('review_items.user_id', $user->id)
            ->where('review_items.due_on', '<=', $user->localToday())
            ->where('questions.skill_code', $skill)
            ->orderBy('review_items.due_on')
            ->orderBy('review_items.box')
            ->pluck('questions.id');
    }

    /**
     * @param  Collection<int, int>  $exclude
     * @return Collection<int, int>
     */
    private function freshQuestions(User $user, string $skill, int $count, Collection $exclude): Collection
    {
        if ($count <= 0) {
            return collect();
        }
        $levels = config('cap7.cefr_levels');
        $center = $this->centerLevel($user, $skill);
        $i = array_search($center, $levels, true);
        // Répartition : moitié au niveau estimé, un quart en dessous, un quart au-dessus.
        $plan = [
            $center => (int) ceil($count / 2),
            $levels[max(0, $i - 1)] => 0,
            $levels[min(count($levels) - 1, $i + 1)] => 0,
        ];
        $rest = $count - $plan[$center];
        $below = $levels[max(0, $i - 1)];
        $above = $levels[min(count($levels) - 1, $i + 1)];
        $plan[$below] += intdiv($rest, 2);
        $plan[$above] += $rest - intdiv($rest, 2);

        $seen = $user->answers()->pluck('question_id')->merge($exclude)->unique()->all();
        $picked = collect();
        foreach ($plan as $level => $n) {
            if ($n > 0) {
                $picked = $picked->merge($this->pool($skill, $seen)->where('cefr_level', $level)->inRandomOrder()->limit($n)->pluck('id'));
            }
        }
        // Complète si un niveau manque de questions inédites, puis avec des questions déjà vues.
        if ($picked->count() < $count) {
            $picked = $picked->merge($this->pool($skill, [...$seen, ...$picked->all()])->inRandomOrder()->limit($count - $picked->count())->pluck('id'));
        }
        if ($picked->count() < $count) {
            $picked = $picked->merge($this->pool($skill, [...$exclude->all(), ...$picked->all()])->inRandomOrder()->limit($count - $picked->count())->pluck('id'));
        }

        // Ordre croissant de difficulté, comme à l'examen.
        $order = array_flip($levels);

        return Question::query()->whereIn('id', $picked)->get(['id', 'cefr_level', 'position'])
            ->sortBy(fn ($q) => [$order[$q->cefr_level], $q->position])
            ->pluck('id')->values();
    }

    /** @param  array<int, int>  $exclude */
    private function pool(string $skill, array $exclude): Builder
    {
        return Question::query()
            ->where('skill_code', $skill)
            ->whereNotIn('id', $exclude)
            ->whereHas('examSession', fn ($q) => $q->where('number', '>=', config('cap7.practice.first_session')))
            ->when(config('cap7.practice.exclude_media_items'), fn ($q) => $q->where('has_image', false)->where('choices_spoken', false));
    }

    /** Niveau CECR visé selon le dernier NCLC estimé (B1 si inconnu). */
    public function centerLevel(User $user, string $skill): string
    {
        $nclc = $user->latestEstimates()[$skill]->nclc ?? null;

        return match (true) {
            $nclc === null && isset($user->latestEstimates()[$skill]) => 'A2',
            $nclc === null => 'B1',
            $nclc <= 5 => 'B1',
            $nclc <= 7 => 'B2',
            $nclc <= 9 => 'C1',
            default => 'C2',
        };
    }
}
