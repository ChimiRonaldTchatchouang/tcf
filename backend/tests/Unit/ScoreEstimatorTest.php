<?php

use App\Services\Diagnostic\GradedAnswer;
use App\Services\Diagnostic\ScoreEstimator;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

function answers(array $spec): Collection
{
    return collect($spec)->map(fn ($s, $i) => new GradedAnswer("q{$i}", $s[0], $s[1], 'A'));
}

it('donne un score plus haut à qui réussit les niveaux difficiles', function () {
    $estimator = new ScoreEstimator;
    $levels = config('cap7.cefr_levels');

    $weak = $estimator->probabilities($levels, answers([['B1', false], ['A2', true], ['B1', false], ['A2', false]]));
    $strong = $estimator->probabilities($levels, answers([['B1', true], ['B2', true], ['C1', true], ['C2', false]]));

    foreach ($levels as $l) {
        expect($strong[$l])->toBeGreaterThanOrEqual($weak[$l]);
    }
});

it('reste dans les bornes de probabilité', function () {
    $p = (new ScoreEstimator)->probabilities(config('cap7.cefr_levels'), answers([['A1', true], ['A1', true]]));

    expect(min($p))->toBeGreaterThanOrEqual(0.25)->and(max($p))->toBeLessThanOrEqual(0.95);
});
