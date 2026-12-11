<?php

use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    makeQuestionBank('ce');
    makeQuestionBank('co');
});

it('commence au niveau B1 sans réponse', function () {
    $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => []])
        ->assertOk()
        ->assertJsonPath('feedback', null)
        ->assertJsonPath('next.level', 'B1')
        ->assertJsonPath('total', 10);
});

it('ne révèle jamais la bonne réponse dans la question', function () {
    $json = $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => []])->json('next');

    expect($json)->not->toHaveKey('answer')
        ->and(json_encode($json))->not->toContain('is_correct')
        ->and(json_encode($json))->not->toContain('Explication');
});

it('monte d’un niveau après une bonne réponse et corrige la réponse', function () {
    $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => [['item' => 'test-ce-B1-1', 'choice' => 'A']]])
        ->assertOk()
        ->assertJsonPath('feedback.correct', true)
        ->assertJsonPath('feedback.answer', 'A')
        ->assertJsonPath('feedback.explanation', 'Explication')
        ->assertJsonPath('next.level', 'B2');
});

it('descend d’un niveau après une erreur', function () {
    $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => [['item' => 'test-ce-B1-1', 'choice' => 'B']]])
        ->assertJsonPath('feedback.correct', false)
        ->assertJsonPath('next.level', 'A2');
});

it('ne repose jamais une question déjà vue', function () {
    $answers = [];
    for ($i = 0; $i < 9; $i++) {
        $next = $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => $answers])->json('next');
        $answers[] = ['item' => $next['item'], 'choice' => 'A'];
    }
    expect(collect($answers)->pluck('item')->unique())->toHaveCount(9);
});

it('s’arrête après 10 réponses', function () {
    $answers = collect(range(1, 3))->flatMap(fn ($i) => [
        ['item' => "test-ce-A1-{$i}", 'choice' => 'A'],
        ['item' => "test-ce-A2-{$i}", 'choice' => 'A'],
        ['item' => "test-ce-B1-{$i}", 'choice' => 'A'],
    ])->push(['item' => 'test-ce-B2-1', 'choice' => 'A'])->all();

    $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => $answers])
        ->assertOk()
        ->assertJsonPath('next', null)
        ->assertJsonPath('answered', 10);
});

it('refuse une question inconnue ou d’une autre épreuve', function () {
    $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => [['item' => 'test-co-B1-1', 'choice' => 'A']]])
        ->assertUnprocessable();
});

it('renvoie la consigne de la mini-expression écrite', function () {
    $this->artisan('content:import')->assertSuccessful();

    $this->getJson('/api/v1/diagnostic/writing')
        ->assertOk()
        ->assertJsonPath('min_words', 80)
        ->assertJsonPath('max_words', 120);
});

it('calcule le résultat et la feuille de route', function () {
    $strong = fn (string $skill) => collect(['B1', 'B2', 'C1', 'C2'])->flatMap(fn ($l) => [
        ['item' => "test-{$skill}-{$l}-1", 'choice' => 'A'],
        ['item' => "test-{$skill}-{$l}-2", 'choice' => 'A'],
    ])->all();

    $response = $this->postJson('/api/v1/diagnostic/result', [
        'answers' => ['co' => $strong('co'), 'ce' => [['item' => 'test-ce-B1-1', 'choice' => 'B']]],
        'profile' => ['exam_date' => now()->addWeeks(12)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20],
        'writing' => ['words' => 95],
    ])->assertOk();

    expect($response->json('skills.co.nclc'))->toBeGreaterThanOrEqual(7)
        ->and($response->json('skills.ce.score'))->toBeLessThan($response->json('skills.co.score'))
        ->and($response->json('skills.ee.status'))->toBe('pending')
        ->and($response->json('plan.weeks'))->toBe(12)
        ->and($response->json('plan.priorities.0'))->toBe('ce');
});

it('refuse une date d’examen passée', function () {
    $this->postJson('/api/v1/diagnostic/result', [
        'answers' => ['co' => [], 'ce' => []],
        'profile' => ['exam_date' => now()->subDay()->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20],
    ])->assertUnprocessable();
});
