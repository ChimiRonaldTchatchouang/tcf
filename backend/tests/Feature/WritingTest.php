<?php

use App\Jobs\GradeEeSubmission;
use App\Mail\EeGradedMail;
use App\Mail\ScoreMail;
use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\NclcEstimate;
use App\Models\User;
use App\Services\Ai\ClaudeClient;
use App\Services\Writing\ClaudeWritingGrader;
use App\Services\Writing\Feedback;
use App\Services\Writing\GradingFailed;
use App\Services\Writing\WritingGrader;
use App\Services\Writing\WritingService;
use Database\Seeders\DatabaseSeeder;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
});

/** Session d'EE (3 tâches) ; numéro ≥ 11 = entraînement, ≤ 10 = examen blanc. */
function makeWritingSession(int $number): ExamSession
{
    $id = sprintf('tcf-ee-s%02d', $number);
    $session = ExamSession::query()->create([
        'id' => $id, 'exam' => 'tcf', 'skill_code' => 'ee', 'number' => $number, 'title' => "EE {$number}",
        'duration_seconds' => 3600, 'status' => 'published',
    ]);
    foreach ([1 => [60, 120], 2 => [120, 150], 3 => [120, 180]] as $no => [$min, $max]) {
        EeTask::query()->create([
            'ref' => "{$id}-t{$no}", 'context' => 'session', 'exam_session_id' => $id, 'task_no' => $no,
            'genre' => 'courriel', 'prompt_fr' => "Consigne {$no}", 'min_words' => $min, 'max_words' => $max,
            'cefr_target' => 'B1', 'documents_json' => $no === 3 ? [['titre' => 'Document 1', 'texte' => 'Pour.'], ['titre' => 'Document 2', 'texte' => 'Contre.']] : [],
            'model_answer_fr' => 'Corrigé modèle.', 'expected_points_json' => ['Point attendu'],
            'rubric_json' => [['critere' => 'Réalisation', 'description' => 'Consigne']],
        ]);
    }

    return $session;
}

function words(int $n): string
{
    return trim(str_repeat('mot ', $n));
}

function learner(string $email = 'awa@example.com'): User
{
    $user = User::create([
        'email' => $email, 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(10)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $user->settings()->create();

    return $user->refresh();
}

function writer(): User
{
    $user = learner();
    test()->actingAs($user);

    return $user;
}

it('liste les tâches d’entraînement par type, sans les sessions d’examen blanc', function () {
    makeWritingSession(11);
    makeWritingSession(1);
    writer();

    $this->getJson('/api/v1/ee/tasks')->assertOk()
        ->assertJsonCount(3, 'groups')
        ->assertJsonCount(1, 'groups.0.tasks')
        ->assertJsonPath('groups.0.tasks.0.ref', 'tcf-ee-s11-t1')
        ->assertJsonPath('remaining_today', 10);

    $this->getJson('/api/v1/ee/tasks/tcf-ee-s11-t3')->assertOk()
        ->assertJsonCount(2, 'task.documents')
        ->assertJsonMissingPath('task.model_answer');
    $this->getJson('/api/v1/ee/tasks/tcf-ee-s01-t1')->assertNotFound();
});

it('corrige une production d’entraînement, donne le NCLC et envoie la note par e-mail', function () {
    makeWritingSession(11);
    $user = writer();
    $uuid = (string) Str::uuid();

    // File synchrone en test : la correction (factice) est faite pendant la requête.
    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-ee-s11-t1', 'text' => words(80)])
        ->assertStatus(202);

    $this->getJson("/api/v1/ee/submissions/{$uuid}")->assertOk()
        ->assertJsonPath('submission.status', 'done')
        ->assertJsonPath('submission.score_20', 11)
        ->assertJsonPath('submission.nclc', 7)
        ->assertJsonCount(4, 'submission.feedback.criteria')
        ->assertJsonCount(3, 'submission.feedback.next_steps')
        ->assertJsonPath('submission.task.model_answer', 'Corrigé modèle.');

    expect(NclcEstimate::where('user_id', $user->id)->where('skill_code', 'ee')->value('nclc'))->toBe(7);
    Mail::assertQueued(EeGradedMail::class, fn ($m) => $m->hasTo('awa@example.com'));

    // Rejouer le même dépôt (réseau coupé puis rétabli) ne crée pas de doublon.
    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-ee-s11-t1', 'text' => words(80)])->assertOk();
    expect(EeSubmission::count())->toBe(1);
});

it('met la copie en file d’attente et la corrige plus tard (cron)', function () {
    makeWritingSession(11);
    writer();
    Queue::fake();
    $uuid = (string) Str::uuid();

    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-ee-s11-t2', 'text' => words(130)])
        ->assertStatus(202)->assertJsonPath('submission.status', 'queued')->assertJsonPath('submission.feedback', null);
    Queue::assertPushed(GradeEeSubmission::class);

    (new GradeEeSubmission(EeSubmission::firstWhere('uuid', $uuid)->id))->handle(app(WritingGrader::class), app(WritingService::class));
    $this->getJson("/api/v1/ee/submissions/{$uuid}")->assertJsonPath('submission.status', 'done');
});

it('passe la copie en échec si la correction est invalide, sans la décompter', function () {
    makeWritingSession(11);
    writer();
    $uuid = (string) Str::uuid();

    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-ee-s11-t1', 'text' => words(70).' [[echec]]'])->assertStatus(202);
    $this->getJson("/api/v1/ee/submissions/{$uuid}")
        ->assertJsonPath('submission.status', 'failed')
        ->assertJsonPath('submission.error', 'invalid_output')
        ->assertJsonPath('submission.score_20', null);
    $this->getJson('/api/v1/ee/tasks')->assertJsonPath('remaining_today', 10);
    Mail::assertNotQueued(EeGradedMail::class);
});

it('limite le nombre de corrections par jour', function () {
    makeWritingSession(11);
    writer();
    config(['cap7.ai.daily_limit' => 1]);

    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => (string) Str::uuid(), 'task' => 'tcf-ee-s11-t1', 'text' => words(80)])->assertStatus(202);
    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => (string) Str::uuid(), 'task' => 'tcf-ee-s11-t1', 'text' => words(80)])
        ->assertStatus(429)->assertJsonPath('reason', 'daily_limit');
});

it('refuse une tâche inconnue ou d’examen blanc, et un texte manquant', function () {
    makeWritingSession(1);
    writer();
    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => (string) Str::uuid(), 'task' => 'tcf-ee-s01-t1', 'text' => 'Bonjour'])
        ->assertUnprocessable()->assertJsonValidationErrors('task');
    $this->postJson('/api/v1/ee/submissions', ['client_uuid' => 'pas-un-uuid', 'task' => 'x'])
        ->assertUnprocessable()->assertJsonValidationErrors(['client_uuid', 'text']);
});

it('ne montre pas la copie d’un autre apprenant', function () {
    makeWritingSession(11);
    $other = learner('ali@example.com');
    $sub = EeSubmission::query()->create(['uuid' => (string) Str::uuid(), 'user_id' => $other->id, 'context' => 'practice', 'text' => 'x', 'word_count' => 1, 'status' => 'queued']);
    writer();
    $this->getJson("/api/v1/ee/submissions/{$sub->uuid}")->assertNotFound();
});

it('fait passer l’examen blanc d’EE : 3 tâches, moyenne des notes, note par e-mail', function () {
    makeWritingSession(1);
    $user = writer();

    grantAccess(auth()->user());
    $start = $this->postJson('/api/v1/exams/tcf-ee-s01/start')->assertCreated()
        ->assertJsonCount(3, 'tasks')
        ->assertJsonMissingPath('tasks.0.model_answer')
        ->assertJsonPath('attempt.duration_seconds', 3600);
    $uuid = $start->json('attempt.uuid');

    // T1 et T2 dans les bornes (11/20), T3 trop courte (7/20) : moyenne 9,67 → 10.
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['texts' => [
        ['task' => 'tcf-ee-s01-t1', 'text' => words(80)],
        ['task' => 'tcf-ee-s01-t2', 'text' => words(130)],
        ['task' => 'tcf-ee-s01-t3', 'text' => words(50)],
    ]])->assertOk()
        ->assertJsonPath('attempt.status', 'done')
        ->assertJsonPath('attempt.score', 10)
        ->assertJsonPath('attempt.nclc', 7)
        ->assertJsonCount(3, 'submissions');

    expect(EeSubmission::where('exam_attempt_id', ExamAttempt::firstWhere('uuid', $uuid)->id)->count())->toBe(3);
    Mail::assertQueued(ScoreMail::class, fn ($m) => $m->attempt->skill_code === 'ee');
    Mail::assertNotQueued(EeGradedMail::class);
    expect(NclcEstimate::where('user_id', $user->id)->where('skill_code', 'ee')->where('source', 'exam')->exists())->toBeTrue();

    // Deuxième remise : ignorée.
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['texts' => []])->assertOk();
    expect(EeSubmission::count())->toBe(3);

    $this->getJson('/api/v1/exams')->assertOk()->assertJsonPath('sessions.0.skill', 'ee')->assertJsonPath('sessions.0.best.score', 10);
});

it('note 0 une tâche d’examen rendue vide, sans appel à l’IA', function () {
    makeWritingSession(1);
    writer();
    grantAccess(auth()->user());
    $uuid = $this->postJson('/api/v1/exams/tcf-ee-s01/start')->json('attempt.uuid');

    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['texts' => [['task' => 'tcf-ee-s01-t1', 'text' => words(80)]]])
        ->assertOk()->assertJsonPath('attempt.score', 4); // (11 + 0 + 0) / 3
    expect(EeSubmission::where('word_count', 0)->where('status', 'done')->where('score_20', 0)->count())->toBe(2);
});

it('montre « correction en cours » tant que les tâches ne sont pas corrigées', function () {
    makeWritingSession(1);
    writer();
    Queue::fake();
    grantAccess(auth()->user());
    $uuid = $this->postJson('/api/v1/exams/tcf-ee-s01/start')->json('attempt.uuid');
    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['texts' => [['task' => 'tcf-ee-s01-t1', 'text' => words(80)]]])
        ->assertOk()->assertJsonPath('attempt.status', 'grading')->assertJsonPath('attempt.score', null);
});

it('appelle l’API Claude avec le schéma, l’effort, la réflexion adaptative et le repli serveur', function () {
    makeWritingSession(11);
    $task = EeTask::firstWhere('ref', 'tcf-ee-s11-t3');
    config(['cap7.ai.key' => 'sk-test', 'cap7.ai.model' => 'claude-opus-5-5', 'cap7.ai.effort' => 'medium']);
    $feedback = [
        'score_20' => 12,
        'criteria' => array_map(fn ($k) => ['key' => $k, 'score' => 3, 'comment' => 'Bien.'], Feedback::CRITERIA),
        'summary' => 'Bon texte.', 'strengths' => ['Clair'],
        'annotations' => [['excerpt' => 'il faut que tu vas', 'problem' => 'Subjonctif', 'correction' => 'il faut que tu ailles', 'rule' => 'Il faut que + subjonctif.']],
        'improved_version' => 'Texte amélioré.', 'next_steps' => ['Un', 'Deux', 'Trois'],
    ];
    $history = [];
    $stack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
        'content' => [['type' => 'text', 'text' => json_encode($feedback)]],
        'stop_reason' => 'end_turn', 'stop_sequence' => null,
        'usage' => ['input_tokens' => 1200, 'output_tokens' => 900],
    ]))]));
    $stack->push(Middleware::history($history));

    $result = (new ClaudeWritingGrader(new ClaudeClient(new GuzzleClient(['handler' => $stack]))))->grade($task, 'Mon texte', 2, 'en');

    expect($result['feedback']['score_20'])->toBe(12)
        ->and($result['input_tokens'])->toBe(1200)
        ->and($result['model'])->toBe('claude-opus-5-5');
    $request = $history[0]['request'];
    $body = json_decode((string) $request->getBody(), true);
    expect($request->getHeaderLine('anthropic-beta'))->toContain('server-side-fallback-2026-07-01')
        ->and($body['model'])->toBe('claude-opus-5-5')
        ->and($body['fallbacks'])->toBe('default')
        ->and($body['thinking'])->toBe(['type' => 'adaptive'])
        ->and($body['output_config']['effort'])->toBe('medium')
        ->and($body['output_config']['format']['type'])->toBe('json_schema')
        ->and($body['messages'][0]['content'])->toContain('<production>')->toContain('Langue des commentaires : en')->toContain('Document 2');
});

it('signale un refus du modèle et une sortie invalide', function () {
    makeWritingSession(11);
    $task = EeTask::firstWhere('ref', 'tcf-ee-s11-t1');
    config(['cap7.ai.key' => 'sk-test']);
    $reply = fn (string $stop, string $text) => new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
        'content' => [['type' => 'text', 'text' => $text]], 'stop_reason' => $stop, 'stop_sequence' => null,
        'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
    ]));
    $grader = fn (Response $r) => new ClaudeWritingGrader(new ClaudeClient(new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([$r]))])));

    expect(fn () => $grader($reply('refusal', ''))->grade($task, 'x', 1, 'fr'))->toThrow(GradingFailed::class, 'refused');
    expect(fn () => $grader($reply('end_turn', '{"score_20": 25}'))->grade($task, 'x', 1, 'fr'))->toThrow(GradingFailed::class, 'invalid_output');
});

it('refuse de corriger sans clé d’API', function () {
    makeWritingSession(11);
    config(['cap7.ai.key' => null]);
    expect(fn () => (new ClaudeWritingGrader(new ClaudeClient))->grade(EeTask::first(), 'x', 1, 'fr'))->toThrow(GradingFailed::class, 'unavailable');
});

it('corrige aussi l’écrit du diagnostic après l’inscription', function () {
    EeTask::query()->create(['ref' => 'diag-ee-01', 'context' => 'diagnostic', 'task_no' => 1, 'prompt_fr' => 'Écrivez.', 'min_words' => 5, 'max_words' => 120]);
    $user = learner();
    app(WritingService::class)->submit($user, EeTask::first(), words(20), 'diagnostic');

    expect(EeSubmission::first()->status)->toBe('done')
        ->and(NclcEstimate::where('user_id', $user->id)->where('skill_code', 'ee')->value('source'))->toBe('diagnostic');
    Mail::assertQueued(EeGradedMail::class);
});
