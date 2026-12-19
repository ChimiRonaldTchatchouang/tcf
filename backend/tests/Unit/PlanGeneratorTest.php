<?php

use App\Services\Planning\PlanGenerator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

function plan(int $weeks, array $estimates, int $target = 7): array
{
    $today = CarbonImmutable::parse('2026-12-14');

    return (new PlanGenerator)->generate(
        $today,
        $today->addWeeks($weeks),
        ['co' => $target, 'ce' => $target, 'ee' => $target],
        $estimates,
        20,
    );
}

it('répartit les phases et finit par la dernière ligne droite', function () {
    $p = plan(10, ['co' => 6, 'ce' => 5, 'ee' => null]);
    $phases = array_column($p['schedule'], 'phase');

    expect($p['weeks'])->toBe(10)
        ->and($phases)->toHaveCount(10)
        ->and($phases[0])->toBe('foundations')
        ->and(end($phases))->toBe('final')
        ->and(array_count_values($phases))->toBe(['foundations' => 3, 'consolidation' => 4, 'simulation' => 2, 'final' => 1]);
});

it('cible d’abord l’épreuve la plus éloignée de l’objectif', function () {
    $p = plan(10, ['co' => 6, 'ce' => 4, 'ee' => null]);

    expect($p['priorities'][0])->toBe('ce')
        ->and($p['schedule'][0]['focus'][0])->toBe('ce');
});

it('planifie un examen blanc à J-4 la dernière semaine', function () {
    $p = plan(6, ['co' => 6, 'ce' => 6, 'ee' => null]);
    $last = end($p['schedule']);

    expect($last['mock_exams'][0]['due_on'])->toBe('2027-01-21');
});

it('numérote les examens blancs dans l’ordre (1 à 10 puis 21 à 50), jamais une session d’entraînement', function () {
    $p = plan(40, ['co' => 4, 'ce' => 4, 'ee' => 4], 10);
    $sessions = collect($p['schedule'])->flatMap(fn ($w) => $w['mock_exams'])->groupBy('skill');

    foreach ($sessions as $list) {
        $numbers = $list->pluck('session')->all();
        expect($numbers)->toBe(array_slice(array_merge(range(1, 10), range(21, 50)), 0, count($numbers)));
    }
});

it('signale un objectif irréaliste et propose un palier', function () {
    $p = plan(4, ['co' => 4, 'ce' => 4, 'ee' => null], 9);

    expect($p['realistic'])->toBeFalse()
        ->and($p['suggested_target'])->toBeLessThan(9);
});

it('juge réaliste un petit écart avec du temps', function () {
    expect(plan(16, ['co' => 6, 'ce' => 6, 'ee' => null])['realistic'])->toBeTrue();
});

it('fonctionne avec une seule semaine', function () {
    $p = plan(1, ['co' => 6, 'ce' => 6, 'ee' => null]);

    expect(array_column($p['schedule'], 'phase'))->toBe(['final']);
});
