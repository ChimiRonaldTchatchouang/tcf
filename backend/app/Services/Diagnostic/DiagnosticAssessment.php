<?php

namespace App\Services\Diagnostic;

use App\Services\Planning\PlanGenerator;
use Carbon\CarbonImmutable;

/** Corrige un diagnostic complet et en déduit NCLC estimés et feuille de route. */
class DiagnosticAssessment
{
    public function __construct(
        private readonly AnswerGrader $grader,
        private readonly ScoreEstimator $estimator,
        private readonly PlanGenerator $planner,
    ) {}

    /** Règles de validation communes (résultat anonyme et inscription). @return array<string, mixed> */
    public static function rules(string $prefix = ''): array
    {
        $perSkill = (int) config('cap7.diagnostic.items_per_skill');

        return [
            "{$prefix}answers" => ['required', 'array'],
            "{$prefix}answers.co" => ['present', 'array', "max:{$perSkill}"],
            "{$prefix}answers.ce" => ['present', 'array', "max:{$perSkill}"],
            "{$prefix}answers.*.*.item" => ['required', 'string', 'max:48'],
            "{$prefix}answers.*.*.choice" => ['required', 'in:A,B,C,D'],
        ];
    }

    /**
     * @param  array{co: list<array{item:string,choice:string}>, ce: list<array{item:string,choice:string}>}  $answers
     * @return array{skills: array<string, mixed>, plan: array<string, mixed>}
     */
    public function assess(array $answers, string $examDate, int $target, int $minutesPerDay, ?int $words = null): array
    {
        $skills = [];
        foreach (['co', 'ce'] as $skill) {
            $skills[$skill] = $this->estimator->estimate($skill, $this->grader->grade($skill, $answers[$skill]));
        }
        // L'expression écrite sera corrigée par IA (jalon J5) : pas d'estimation inventée en attendant.
        $skills['ee'] = ['status' => 'pending', 'words' => $words];

        $plan = $this->plan($examDate, $target, $minutesPerDay, [
            'co' => $skills['co']['nclc'],
            'ce' => $skills['ce']['nclc'],
            'ee' => null,
        ]);

        return ['skills' => $skills, 'plan' => $plan];
    }

    /** @param  array<string, ?int>  $estimates */
    public function plan(string $examDate, int $target, int $minutesPerDay, array $estimates): array
    {
        return $this->planner->generate(
            CarbonImmutable::today(),
            CarbonImmutable::parse($examDate),
            ['co' => $target, 'ce' => $target, 'ee' => $target],
            // Sous le NCLC 4 : on planifie comme pour un NCLC 3.
            array_map(fn ($n) => $n, ['co' => $estimates['co'] ?? 3, 'ce' => $estimates['ce'] ?? 3, 'ee' => $estimates['ee'] ?? null]),
            $minutesPerDay,
        );
    }
}
