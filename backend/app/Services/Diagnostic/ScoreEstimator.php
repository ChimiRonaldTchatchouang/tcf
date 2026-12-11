<?php

namespace App\Services\Diagnostic;

use App\Models\NclcBand;
use Illuminate\Support\Collection;

/**
 * Estimation (non officielle) du score /699 à partir de réponses étiquetées par niveau CECR.
 * Score attendu = somme, sur une session type, de (nombre d'items du niveau × poids × probabilité de réussite).
 * La probabilité est observée là où il y a des réponses (lissage de Laplace) et extrapolée ailleurs.
 */
class ScoreEstimator
{
    /**
     * @param  Collection<int, GradedAnswer>  $graded
     * @return array{score:int, low:int, high:int, nclc:?int, nclc_low:?int, nclc_high:?int, answered:int, correct:int}
     */
    public function estimate(string $skill, Collection $graded): array
    {
        $levels = config('cap7.cefr_levels');
        $weights = config('cap7.weights');
        $distribution = config('cap7.distribution');
        $max = (int) config('cap7.max_score');

        $p = $this->probabilities($levels, $graded);

        $score = 0.0;
        foreach ($levels as $l) {
            $score += $distribution[$l] * $weights[$l] * $p[$l];
        }
        $score = (int) round(min($max, $score));

        $n = max(1, $graded->count());
        $half = (int) round(config('cap7.diagnostic.uncertainty') / sqrt($n));
        $low = max(0, $score - $half);
        $high = min($max, $score + $half);

        return [
            'score' => $score,
            'low' => $low,
            'high' => $high,
            'nclc' => NclcBand::nclcFor('tcf', $skill, $score),
            'nclc_low' => NclcBand::nclcFor('tcf', $skill, $low),
            'nclc_high' => NclcBand::nclcFor('tcf', $skill, $high),
            'answered' => $graded->count(),
            'correct' => $graded->where('correct', true)->count(),
        ];
    }

    /**
     * @param  list<string>  $levels
     * @param  Collection<int, GradedAnswer>  $graded
     * @return array<string, float>
     */
    public function probabilities(array $levels, Collection $graded): array
    {
        $step = (float) config('cap7.diagnostic.extrapolation_step');
        $floor = (float) config('cap7.diagnostic.p_floor');
        $ceiling = (float) config('cap7.diagnostic.p_ceiling');

        $observed = [];
        foreach ($levels as $l) {
            $answers = $graded->where('level', $l);
            if ($answers->isNotEmpty()) {
                $observed[$l] = ($answers->where('correct', true)->count() + 0.5) / ($answers->count() + 1);
            }
        }

        if ($observed === []) {
            return array_fill_keys($levels, $floor);
        }

        $p = [];
        foreach ($levels as $i => $l) {
            if (isset($observed[$l])) {
                $p[$l] = $observed[$l];

                continue;
            }
            // Niveau non testé : on part du niveau observé le plus proche, en dessous (plus difficile → moins de réussite)
            // ou au-dessus (plus facile → plus de réussite).
            $below = null;
            $above = null;
            for ($j = $i - 1; $j >= 0; $j--) {
                if (isset($observed[$levels[$j]])) {
                    $below = [$i - $j, $observed[$levels[$j]]];
                    break;
                }
            }
            for ($j = $i + 1; $j < count($levels); $j++) {
                if (isset($observed[$levels[$j]])) {
                    $above = [$j - $i, $observed[$levels[$j]]];
                    break;
                }
            }
            $candidates = [];
            if ($below) {
                $candidates[] = $below[1] - $step * $below[0];
            }
            if ($above) {
                $candidates[] = $above[1] + $step * $above[0];
            }
            $p[$l] = array_sum($candidates) / count($candidates);
        }

        return array_map(fn ($v) => max($floor, min($ceiling, $v)), $p);
    }
}
