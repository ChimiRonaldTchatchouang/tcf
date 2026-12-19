<?php

namespace App\Services\Planning;

use Carbon\CarbonImmutable;

/**
 * Feuille de route jusqu'à la date de l'examen officiel (docs/CONCEPTION.md §10 bis).
 * Phases : fondations → consolidation → simulation → dernière ligne droite (dernière semaine).
 */
class PlanGenerator
{
    /**
     * @param  array<string, int>  $targets  NCLC visé par épreuve
     * @param  array<string, ?int>  $estimates  NCLC estimé par épreuve (null = non évalué)
     * @return array<string, mixed>
     */
    public function generate(CarbonImmutable $today, CarbonImmutable $examDate, array $targets, array $estimates, int $minutesPerDay): array
    {
        $cfg = config('cap7.plan');
        $days = max(1, (int) $today->startOfDay()->diffInDays($examDate->startOfDay(), false));
        $weeks = max(1, (int) ceil($days / 7));

        $gaps = [];
        foreach ($targets as $skill => $target) {
            $estimate = $estimates[$skill] ?? null;
            // Épreuve non évaluée : priorité moyenne (écart de 1) tant qu'on ne sait pas.
            $gaps[$skill] = $estimate === null ? 1 : max(0, $target - $estimate);
        }
        arsort($gaps);

        $months = $days / 30.44;
        $maxGap = max($gaps ?: [0]);
        $realistic = $maxGap <= max(1, floor($months * $cfg['max_nclc_per_month']));
        $suggestedTarget = null;
        if (! $realistic) {
            $known = array_filter($estimates, fn ($v) => $v !== null);
            $floorNclc = $known ? min($known) : 4;
            $suggestedTarget = min(max($targets), $floorNclc + max(1, (int) floor($months * $cfg['max_nclc_per_month'])));
        }

        $phases = $this->phases($weeks, $cfg['phases']);
        $mockSessions = array_values($cfg['mock_sessions']);
        $mockUsed = array_fill_keys(array_keys($targets), 0);
        $plan = [];
        $focusCount = $cfg['focus_skills_per_week'];
        $rotating = array_keys($gaps);

        foreach ($phases as $i => $phase) {
            $start = $today->addWeeks($i);
            $focus = $phase === 'foundations'
                ? array_slice(array_keys(array_filter($gaps, fn ($g) => $g > 0)) ?: $rotating, 0, $focusCount)
                : $this->rotate($rotating, $i, $focusCount);

            $mocks = [];
            $perWeek = $cfg['mock_exams_per_week'][$phase];
            for ($m = 0; $m < $perWeek; $m++) {
                $skill = $focus[$m % count($focus)];
                if ($mockUsed[$skill] >= count($mockSessions)) {
                    continue;
                }
                $number = $mockSessions[$mockUsed[$skill]++];
                $due = $phase === 'final'
                    ? CarbonImmutable::parse(max($today->toDateString(), $examDate->subDays(4)->toDateString()))
                    : $start->addDays(min(6, 2 + 3 * $m));
                $mocks[] = ['skill' => $skill, 'session' => $number, 'due_on' => $due->toDateString()];
            }

            $plan[] = [
                'week' => $i + 1,
                'starts_on' => $start->toDateString(),
                'phase' => $phase,
                'focus' => $focus,
                'daily_minutes' => $minutesPerDay,
                'mock_exams' => $mocks,
            ];
        }

        return [
            'exam_date' => $examDate->toDateString(),
            'days_left' => $days,
            'weeks' => $weeks,
            'realistic' => $realistic,
            'suggested_target' => $suggestedTarget,
            'priorities' => array_keys($gaps),
            'gaps' => $gaps,
            'schedule' => $plan,
        ];
    }

    /**
     * @param  array<string, float>  $shares
     * @return list<string>
     */
    public function phases(int $weeks, array $shares): array
    {
        if ($weeks === 1) {
            return ['final'];
        }
        $before = $weeks - 1;
        if ($before < 3) {
            return [...array_fill(0, $before, 'simulation'), 'final'];
        }
        $total = array_sum($shares);
        $foundations = max(1, (int) round($before * $shares['foundations'] / $total));
        $simulation = max(1, (int) round($before * $shares['simulation'] / $total));
        $consolidation = max(1, $before - $foundations - $simulation);
        $foundations = $before - $simulation - $consolidation;

        return [
            ...array_fill(0, $foundations, 'foundations'),
            ...array_fill(0, $consolidation, 'consolidation'),
            ...array_fill(0, $simulation, 'simulation'),
            'final',
        ];
    }

    /**
     * @param  list<string>  $skills
     * @return list<string>
     */
    private function rotate(array $skills, int $offset, int $count): array
    {
        // Les épreuves prioritaires restent en tête ; la dernière place tourne pour ne rien laisser de côté.
        if (count($skills) <= $count) {
            return $skills;
        }
        $head = array_slice($skills, 0, $count - 1);
        $tail = array_slice($skills, $count - 1);

        return [...$head, $tail[$offset % count($tail)]];
    }
}
