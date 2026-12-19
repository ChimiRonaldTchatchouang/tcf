<?php

use App\Mail\ScoreMail;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\NclcEstimate;
use App\Models\Question;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Account\AccountService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    // Session 2 de CE : 39 questions (distribution officielle 4/6/9/10/6/4), bonne réponse A.
    makeQuestionBank('ce', 1, ['A1'], session: 2);
    Question::query()->delete();
    foreach (config('cap7.distribution') as $level => $n) {
        makeQuestionBank('ce', $n, [$level], session: 2);
    }
    makeQuestionBank('ce', 1, ['B1'], session: 14); // entraînement : pas un examen blanc
    $this->user = User::create([
        'email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(10)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $this->user->settings()->create();
    app(AccountService::class)->regeneratePlan($this->user);
    grantAccess($this->user);
    $this->actingAs($this->user);
});

function allAnswers(callable $choice): array
{
    return Question::where('exam_session_id', 'tcf-ce-s02')->orderBy('id')->get()
        ->map(fn ($q) => ['item' => $q->ref, 'choice' => $choice($q)])->all();
}

it('liste seulement les sessions d’examen blanc', function () {
    $this->getJson('/api/v1/exams')->assertOk()
        ->assertJsonCount(1, 'sessions')
        ->assertJsonPath('sessions.0.id', 'tcf-ce-s02')
        ->assertJsonPath('sessions.0.best', null);
    $this->postJson('/api/v1/exams/tcf-ce-s14/start')->assertNotFound();
});

it('lance un examen blanc sans jamais envoyer les réponses, et le reprend avec le même chrono', function () {
    $res = $this->postJson('/api/v1/exams/tcf-ce-s02/start')->assertCreated();
    expect($res->json('questions'))->toHaveCount(39)
        ->and($res->json('questions.0'))->not->toHaveKeys(['answer', 'explanation'])
        ->and($res->json('attempt.duration_seconds'))->toBe(3600);

    $this->travel(5)->minutes();
    $again = $this->postJson('/api/v1/exams/tcf-ce-s02/start');
    expect($again->json('attempt.uuid'))->toBe($res->json('attempt.uuid'))
        ->and($again->json('attempt.deadline_at'))->toBe($res->json('attempt.deadline_at'));
    $this->getJson('/api/v1/exams/attempts/'.$res->json('attempt.uuid'))->assertStatus(409);
});

it('note l’examen, estime le NCLC, recalcule le plan et envoie la note par e-mail', function () {
    $uuid = $this->postJson('/api/v1/exams/tcf-ce-s02/start')->json('attempt.uuid');
    // Tout juste jusqu'au B2 inclus : 4×3 + 6×9 + 9×15 + 10×21 = 411 points.
    $answers = allAnswers(fn ($q) => in_array($q->cefr_level, ['A1', 'A2', 'B1', 'B2']) ? 'A' : 'B');

    $res = $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['answers' => $answers])->assertOk()
        ->assertJsonPath('attempt.score', 411)
        ->assertJsonPath('attempt.nclc', 6)
        ->assertJsonPath('attempt.correct', 29)
        ->assertJsonPath('attempt.by_level.C1', ['total' => 6, 'correct' => 0]);
    expect($res->json('review'))->toHaveCount(39)
        ->and($res->json('review.38'))->toHaveKeys(['answer', 'choice', 'explanation']);

    expect(NclcEstimate::where('source', 'exam')->first()->nclc)->toBe(6)
        ->and(ReviewItem::count())->toBe(10)
        ->and($this->user->studyPlans()->count())->toBe(2);
    Mail::assertQueued(ScoreMail::class, fn ($m) => $m->attempt->score === 411);

    // Une seconde remise ne change rien.
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['answers' => allAnswers(fn () => 'A')])->assertJsonPath('attempt.score', 411);
    $this->getJson('/api/v1/exams')->assertJsonPath('sessions.0.best.score', 411);
});

it('donne 100 au minimum et marque une remise hors délai', function () {
    $uuid = $this->postJson('/api/v1/exams/tcf-ce-s02/start')->json('attempt.uuid');
    $this->travel(65)->minutes();
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['answers' => []])
        ->assertJsonPath('attempt.score', 100)->assertJsonPath('attempt.nclc', null)->assertJsonPath('attempt.late', true);
});

it('rend l’e-mail de note', function () {
    $uuid = $this->postJson('/api/v1/exams/tcf-ce-s02/start')->json('attempt.uuid');
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['answers' => allAnswers(fn () => 'A')]);
    $mail = (new ScoreMail($this->user, ExamAttempt::first()))->locale('fr');
    $mail->assertHasSubject('Examen blanc CE : NCLC 10 estimé');
    $mail->assertSeeInHtml('Objectif NCLC 7 atteint');
});

it('sert les vrais audios et images de la CO, sans script ni propositions écrites pour Q1 à Q10', function () {
    $this->artisan('content:import')->assertSuccessful();

    $questions = collect($this->postJson('/api/v1/exams/tcf-co-s01/start')->assertCreated()->json('questions'));

    expect($questions)->toHaveCount(39);
    $questions->each(function ($q) {
        expect($q['audio']['url'])->toEndWith("/media/audio/co/{$q['item']}.m4a")
            ->and($q['audio']['script'])->toBe([])
            ->and($q['audio']['seconds'])->toBeGreaterThan(5);
    });
    $first = $questions->firstWhere('item', 'tcf-co-s01-q01');
    expect($first['document']['image']['url'])->toEndWith('/media/images/co/tcf-co-s01-q01.webp')
        ->and(collect($first['choices'])->pluck('text')->filter()->all())->toBe([])
        ->and(collect($questions->firstWhere('item', 'tcf-co-s01-q11')['choices'])->pluck('text')->filter())->toHaveCount(4);
});

it('propose les sessions recomposées 21 à 50 comme examens blancs, avec les audios des questions d’origine', function () {
    $this->artisan('content:import')->assertSuccessful();

    $sessions = collect($this->getJson('/api/v1/exams')->assertOk()->json('sessions'));
    expect($sessions->pluck('id'))->toContain('tcf-co-s21', 'tcf-ce-s30', 'tcf-ee-s25', 'tcf-eo-s21', 'tcf-co-s50', 'tcf-eo-s41')
        ->not->toContain('tcf-ce-s11', 'tcf-ce-s20')
        // Liste continue pour l'apprenant : la session 21 s'affiche « Session 11 ».
        ->and($sessions->where('skill', 'co')->pluck('number')->all())->toBe(range(1, 40));

    $questions = collect($this->postJson('/api/v1/exams/tcf-co-s21/start')->assertCreated()->json('questions'));
    expect($questions)->toHaveCount(39);
    $questions->each(function ($q) {
        expect($q['audio']['url'])->toMatch('#/media/audio/co/tcf-co-s(0[1-9]|10)-q\d{2}\.m4a$#')
            ->and($q['audio']['seconds'])->toBeGreaterThan(5);
    });
});

it('ne met jamais une session recomposée dans l’entraînement', function () {
    $this->artisan('content:import')->assertSuccessful();

    expect(ExamSession::query()->practice()->pluck('number')->unique()->sort()->values()->all())->toBe(range(11, 20))
        ->and(ExamSession::query()->mockExam()->where('skill_code', 'co')->count())->toBe(40);
});
