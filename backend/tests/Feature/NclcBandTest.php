<?php

use App\Models\NclcBand;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('liste les bandes NCLC du TCF Canada', function () {
    $this->getJson('/api/v1/nclc-bands')
        ->assertOk()
        ->assertJsonCount(28, 'data')
        ->assertJsonFragment(['skill_code' => 'ce', 'nclc' => 7, 'min_score' => 453, 'max_score' => 498]);
});

it('refuse un examen inconnu', function () {
    $this->getJson('/api/v1/nclc-bands?exam=ielts')->assertUnprocessable();
});

it('trouve le NCLC correspondant à un score', function (string $skill, int $score, ?int $nclc) {
    expect(NclcBand::nclcFor('tcf', $skill, $score))->toBe($nclc);
})->with([
    ['ce', 453, 7],
    ['ce', 452, 6],
    ['co', 458, 7],
    ['co', 457, 6],
    ['ee', 10, 7],
    ['eo', 3, null],
]);

it('peut être rejoué sans doublon', function () {
    $this->seed(DatabaseSeeder::class);
    expect(NclcBand::count())->toBe(28);
});
