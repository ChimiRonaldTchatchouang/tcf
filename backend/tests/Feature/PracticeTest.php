<?php

use App\Models\Answer;
use App\Models\NclcEstimate;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Account\AccountService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    makeQuestionBank('ce', 3, session: 12);
    makeQuestionBank('ce', 2, session: 3); // session d'examen blanc : jamais en entraînement
    makeQuestionBank('co', 3, session: 15);
    $this->user = User::create([
        'email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(8)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $this->user->settings()->create();
    NclcEstimate::create(['user_id' => $this->user->id, 'skill_code' => 'ce', 'source' => 'diagnostic', 'score' => 470, 'nclc' => 7, 'computed_at' => now()]);
    app(AccountService::class)->regeneratePlan($this->user);
    $this->actingAs($this->user);
});

function answer(string $item, ?string $choice, ?string $session = null, ?string $uuid = null): array
{
    return ['client_uuid' => $uuid ?? (string) Str::uuid(), 'item' => $item, 'choice' => $choice, 'session' => $session, 'time_ms' => 12000];
}

it('compose une séance jouable hors ligne, centrée sur le niveau estimé', function () {
    $res = $this->postJson('/api/v1/practice/sessions', ['skill' => 'ce'])->assertCreated();

    $questions = collect($res->json('questions'));
    expect($res->json('session.total'))->toBe(12)
        ->and($questions)->toHaveCount(12)
        ->and($questions->pluck('item')->filter(fn ($r) => str_contains($r, '-s3-')))->toBeEmpty()
        ->and($questions->first())->toHaveKeys(['answer', 'explanation', 'rule', 'choices'])
        // NCLC 7 → centre B2 : moitié B2, le reste en B1 et C1.
        ->and($questions->pluck('level')->countBy()->all())->toMatchArray(['B1' => 3, 'B2' => 3, 'C1' => 3]);
});

it('enregistre les réponses en lot une seule fois (idempotent)', function () {
    $uuid = $this->postJson('/api/v1/practice/sessions', ['skill' => 'ce'])->json('session.uuid');
    $batch = [answer('test-ce-s12-B2-1', 'A', $uuid), answer('test-ce-s12-B2-2', 'C', $uuid), answer('inconnu', 'A')];

    $this->postJson('/api/v1/answers/batch', ['answers' => $batch])->assertOk()
        ->assertJson(['accepted' => 2, 'duplicates' => 0, 'unknown' => 1]);
    $this->postJson('/api/v1/answers/batch', ['answers' => $batch])->assertJson(['accepted' => 0, 'duplicates' => 2]);

    expect(Answer::count())->toBe(2)
        ->and(Answer::where('is_correct', true)->count())->toBe(1);

    $this->postJson("/api/v1/practice/sessions/{$uuid}/finish")->assertOk()
        ->assertJsonPath('session.correct', 1)
        ->assertJsonPath('session.errors', ['test-ce-s12-B2-2']);
});

it('remet une erreur en révision le lendemain, puis l’espace quand elle est réussie', function () {
    $this->postJson('/api/v1/answers/batch', ['answers' => [answer('test-ce-s12-B1-1', 'B')]]);
    $item = ReviewItem::first();
    expect($item->box)->toBe(1)->and($item->due_on->toDateString())->toBe(now('Africa/Douala')->addDay()->toDateString());

    $this->travel(1)->days();
    $session = $this->postJson('/api/v1/practice/sessions', ['skill' => 'ce'])->json();
    expect($session['questions'][0]['item'])->toBe('test-ce-s12-B1-1');

    $this->postJson('/api/v1/answers/batch', ['answers' => [answer('test-ce-s12-B1-1', 'A')]]);
    expect(ReviewItem::first()->box)->toBe(2)
        ->and(ReviewItem::first()->due_on->toDateString())->toBe(now('Africa/Douala')->addDays(3)->toDateString());
});

it('propose une séance de révisions seules', function () {
    $this->postJson('/api/v1/answers/batch', ['answers' => [answer('test-ce-s12-B1-1', 'B'), answer('test-ce-s12-C1-1', 'C')]]);
    $this->travel(1)->days();

    $this->postJson('/api/v1/practice/sessions', ['skill' => 'ce', 'kind' => 'review'])->assertCreated()
        ->assertJsonPath('session.total', 2);
    $this->getJson('/api/v1/practice')->assertOk()->assertJsonPath('reviews_due', 2);
});

it('refuse une séance vide', function () {
    $this->postJson('/api/v1/practice/sessions', ['skill' => 'co', 'kind' => 'review'])->assertStatus(422);
});

it('compte la série de jours et l’affiche à l’accueil', function () {
    $this->postJson('/api/v1/answers/batch', ['answers' => [answer('test-ce-s12-B1-1', 'A')]]);
    $this->travel(1)->days();
    $this->postJson('/api/v1/answers/batch', ['answers' => [answer('test-ce-s12-B1-2', 'A')]]);

    $this->getJson('/api/v1/home')->assertJsonPath('streak_days', 2)->assertJsonPath('today.available', true);
});

it('ne montre pas la séance d’un autre apprenant', function () {
    $uuid = $this->postJson('/api/v1/practice/sessions', ['skill' => 'ce'])->json('session.uuid');
    $other = User::create(['email' => 'b@example.com', 'password' => 'x', 'first_name' => 'B']);
    $this->actingAs($other)->getJson("/api/v1/practice/sessions/{$uuid}")->assertNotFound();
});
