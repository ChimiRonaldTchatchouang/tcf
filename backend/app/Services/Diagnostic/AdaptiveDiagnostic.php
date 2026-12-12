<?php

namespace App\Services\Diagnostic;

use App\Models\Question;
use Illuminate\Support\Collection;

/**
 * Diagnostic adaptatif en escalier, sans état côté serveur : le client renvoie à chaque pas toutes ses réponses.
 * Bonne réponse : niveau suivant ; mauvaise réponse : niveau précédent ; départ au niveau configuré (B1).
 */
class AdaptiveDiagnostic
{
    /** @var list<string> */
    private array $levels;

    public function __construct()
    {
        $this->levels = config('cap7.cefr_levels');
    }

    /** Questions utilisables pour une épreuve (ressources disponibles). */
    public function pool(string $skill)
    {
        return Question::query()
            ->where('skill_code', $skill)
            // Jamais une question d'examen blanc (sessions 1 à 10) : elle doit rester inédite le jour J.
            ->where(fn ($q) => $q->whereNull('exam_session_id')
                ->orWhereHas('examSession', fn ($s) => $s->where('number', '>=', config('cap7.practice.first_session'))))
            ->when(config('cap7.diagnostic.exclude_image_items'), fn ($q) => $q->where('has_image', false)->where('choices_spoken', false));
    }

    /** @return list<string> niveaux réellement disponibles dans le pool, dans l'ordre CECR */
    public function availableLevels(string $skill): array
    {
        $present = $this->pool($skill)->distinct()->pluck('cefr_level')->all();

        return array_values(array_filter($this->levels, fn ($l) => in_array($l, $present, true)));
    }

    /**
     * @param  Collection<int, GradedAnswer>  $graded  réponses déjà corrigées, dans l'ordre
     */
    public function nextLevel(string $skill, Collection $graded): ?string
    {
        $available = $this->availableLevels($skill);
        if ($available === []) {
            return null;
        }

        $start = config('cap7.diagnostic.start_level');
        $index = $this->closestIndex($available, $start);

        foreach ($graded as $answer) {
            $index = $this->closestIndex($available, $answer->level);
            $index += $answer->correct ? 1 : -1;
            $index = max(0, min(count($available) - 1, $index));
        }

        return $available[$index];
    }

    /** @param  list<string>  $seenRefs */
    public function pickQuestion(string $skill, string $level, array $seenRefs): ?Question
    {
        $base = $this->pool($skill)->whereNotIn('ref', $seenRefs);

        return (clone $base)->where('cefr_level', $level)->inRandomOrder()->first()
            ?? $base->inRandomOrder()->first();
    }

    /** @param  list<string>  $available */
    private function closestIndex(array $available, string $level): int
    {
        $target = array_search($level, $this->levels, true);
        $best = 0;
        foreach ($available as $i => $l) {
            if (abs(array_search($l, $this->levels, true) - $target) < abs(array_search($available[$best], $this->levels, true) - $target)) {
                $best = $i;
            }
        }

        return $best;
    }
}
