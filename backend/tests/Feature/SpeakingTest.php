<?php

use App\Mail\EeGradedMail;
use App\Mail\ScoreMail;
use App\Models\EoSubmission;
use App\Models\EoTask;
use App\Models\ExamSession;
use App\Models\NclcEstimate;
use App\Models\User;
use App\Services\Ai\ClaudeClient;
use App\Services\Speaking\ClaudeExaminer;
use App\Services\Speaking\ClaudeSpeakingGrader;
use App\Services\Speaking\Examiner;
use App\Services\Writing\Feedback;
use App\Services\Writing\GradingFailed;
use Database\Seeders\DatabaseSeeder;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
});

function makeSpeakingSession(int $number): ExamSession
{
    $id = sprintf('tcf-eo-s%02d', $number);
    $session = ExamSession::query()->create([
        'id' => $id, 'exam' => 'tcf', 'skill_code' => 'eo', 'number' => $number, 'title' => "EO {$number}",
        'duration_seconds' => 720, 'status' => 'published',
    ]);
    foreach ([1 => ['entretien_dirige', 0, 120], 2 => ['interaction', 120, 330], 3 => ['point_de_vue', 0, 270]] as $no => [$kind, $prep, $speak]) {
        EoTask::query()->create([
            'ref' => "{$id}-t{$no}", 'exam_session_id' => $id, 'task_no' => $no, 'kind' => $kind, 'name_fr' => "Tâche {$no}",
            'prompt_fr' => "Consigne {$no}", 'prep_seconds' => $prep, 'speak_seconds' => $speak,
            'opening_fr' => "Bonjour {$no}", 'role_card_fr' => $kind === 'interaction' ? 'Salle ouverte de 6 h à 22 h. Abonnement : 45 $.' : null,
            'follow_ups_json' => ['Avez-vous d’autres questions ?'], 'expected_points_json' => ['Saluer'], 'cefr_target' => 'B1',
        ]);
    }

    return $session;
}

function speaker(string $email = 'awa@example.com'): User
{
    $user = User::create([
        'email' => $email, 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(10)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $user->settings()->create();
    test()->actingAs($user);

    return $user->refresh();
}

function turns(string $answer = 'Je m’appelle Awa, je viens de Douala et je travaille comme comptable.'): array
{
    return [['role' => 'examiner', 'text' => 'Bonjour 1'], ['role' => 'candidate', 'text' => $answer, 'seconds' => 70]];
}

it('liste les tâches d’oral d’entraînement, sans la fiche de rôle', function () {
    makeSpeakingSession(11);
    makeSpeakingSession(1);
    speaker();

    $this->getJson('/api/v1/eo/tasks')->assertOk()
        ->assertJsonCount(1, 'groups.1.tasks')
        ->assertJsonPath('groups.1.tasks.0.ref', 'tcf-eo-s11-t2')
        ->assertJsonPath('remaining_today', 10);
    $this->getJson('/api/v1/eo/tasks/tcf-eo-s11-t2')->assertOk()
        ->assertJsonPath('task.prep_seconds', 120)
        ->assertJsonPath('task.opening', 'Bonjour 2')
        ->assertJsonMissingPath('task.role_card');
    $this->getJson('/api/v1/eo/tasks/tcf-eo-s01-t1')->assertNotFound();
});

it('fait répondre l’examinateur pendant l’interaction', function () {
    makeSpeakingSession(11);
    speaker();
    $this->postJson('/api/v1/eo/turns', ['task' => 'tcf-eo-s11-t2', 'turns' => [
        ['role' => 'examiner', 'text' => 'Je vous écoute.'],
        ['role' => 'candidate', 'text' => 'Quels sont vos horaires ?'],
    ]])->assertOk()->assertJsonPath('reply', fn ($r) => str_contains($r, '6 h'));

    // Pas d'examinateur IA hors interaction, ni sur un examen blanc non commencé.
    $this->postJson('/api/v1/eo/turns', ['task' => 'tcf-eo-s11-t1', 'turns' => [['role' => 'candidate', 'text' => 'x']]])->assertNotFound();
    makeSpeakingSession(1);
    $this->postJson('/api/v1/eo/turns', ['task' => 'tcf-eo-s01-t2', 'turns' => [['role' => 'candidate', 'text' => 'x']]])->assertNotFound();
});

it('relance sans l’IA si l’examinateur ne répond pas', function () {
    makeSpeakingSession(11);
    speaker();
    $this->mock(Examiner::class)->shouldReceive('reply')->andThrow(new GradingFailed('unavailable'));
    $this->postJson('/api/v1/eo/turns', ['task' => 'tcf-eo-s11-t2', 'turns' => [['role' => 'candidate', 'text' => 'Bonjour']]])
        ->assertOk()->assertJsonPath('reply', 'Avez-vous d’autres questions ?');
});

it('corrige une prise de parole, donne le NCLC et envoie la note par e-mail', function () {
    makeSpeakingSession(11);
    $user = speaker();
    $uuid = (string) Str::uuid();

    $this->postJson('/api/v1/eo/submissions', [
        'client_uuid' => $uuid, 'task' => 'tcf-eo-s11-t1', 'turns' => turns(), 'speaking_seconds' => 110, 'confidence' => 0.86,
    ])->assertStatus(202);

    $this->getJson("/api/v1/eo/submissions/{$uuid}")->assertOk()
        ->assertJsonPath('submission.status', 'done')
        ->assertJsonPath('submission.score_20', 11)
        ->assertJsonPath('submission.nclc', 7)
        ->assertJsonPath('submission.feedback.criteria.1.key', 'fluency')
        ->assertJsonPath('submission.text', 'Je m’appelle Awa, je viens de Douala et je travaille comme comptable.');

    $sub = EoSubmission::firstWhere('uuid', $uuid);
    expect($sub->word_count)->toBe(12)->and($sub->confidence)->toBe(0.86);
    expect(NclcEstimate::where('user_id', $user->id)->where('skill_code', 'eo')->value('nclc'))->toBe(7);
    Mail::assertQueued(EeGradedMail::class, fn ($m) => $m->skill === 'eo' && $m->hasTo('awa@example.com'));

    $this->postJson('/api/v1/eo/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-eo-s11-t1', 'turns' => turns(), 'speaking_seconds' => 110])->assertOk();
    expect(EoSubmission::count())->toBe(1);
});

it('note 0 une prise de parole où rien n’a été entendu', function () {
    makeSpeakingSession(11);
    speaker();
    $uuid = (string) Str::uuid();
    $this->postJson('/api/v1/eo/submissions', ['client_uuid' => $uuid, 'task' => 'tcf-eo-s11-t3', 'turns' => [['role' => 'examiner', 'text' => 'Sujet'], ['role' => 'candidate', 'text' => '']], 'speaking_seconds' => 0])
        ->assertStatus(202)->assertJsonPath('submission.status', 'done')->assertJsonPath('submission.score_20', 0);
});

it('fait passer l’examen blanc d’oral : 3 tâches, moyenne, note par e-mail', function () {
    makeSpeakingSession(1);
    speaker();
    grantAccess(auth()->user());
    $start = $this->postJson('/api/v1/exams/tcf-eo-s01/start')->assertCreated()->assertJsonCount(3, 'tasks')->assertJsonPath('tasks.1.kind', 'interaction');
    $uuid = $start->json('attempt.uuid');
    // 12 min de parole + 2 min de préparation + 3 min de transitions.
    expect(now()->diffInSeconds($start->json('attempt.deadline_at')))->toBeGreaterThan(1015);

    // Pendant l'examen, l'examinateur de la tâche 2 répond.
    $this->postJson('/api/v1/eo/turns', ['task' => 'tcf-eo-s01-t2', 'turns' => [['role' => 'candidate', 'text' => 'Bonjour, quels sont vos tarifs ?']]])->assertOk();

    $this->postJson("/api/v1/exams/attempts/{$uuid}/submit", ['recordings' => [
        ['task' => 'tcf-eo-s01-t1', 'turns' => turns(), 'speaking_seconds' => 115, 'confidence' => 0.9],
        ['task' => 'tcf-eo-s01-t2', 'turns' => turns('Quels sont vos horaires ?'), 'speaking_seconds' => 100],
    ]])->assertOk()
        ->assertJsonPath('attempt.skill', 'eo')
        ->assertJsonPath('attempt.status', 'done')
        ->assertJsonPath('attempt.score', 6) // (11 + 6 + 0) / 3
        ->assertJsonCount(3, 'submissions');
    Mail::assertQueued(ScoreMail::class, fn ($m) => $m->attempt->skill_code === 'eo');
});

it('appelle Claude pour l’examinateur (effort bas) et pour la correction (schéma de l’oral)', function () {
    makeSpeakingSession(11);
    $task = EoTask::firstWhere('ref', 'tcf-eo-s11-t2');
    config(['cap7.ai.key' => 'sk-test']);
    $history = [];
    $reply = fn (string $text) => new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
        'content' => [['type' => 'text', 'text' => $text]], 'stop_reason' => 'end_turn', 'stop_sequence' => null,
        'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
    ]));
    $feedback = [
        'score_20' => 13,
        'criteria' => array_map(fn ($k) => ['key' => $k, 'score' => 3, 'comment' => 'Bien.'], Feedback::SPEAKING_CRITERIA),
        'summary' => 'Bien.', 'strengths' => [], 'annotations' => [], 'improved_version' => 'Modèle.', 'next_steps' => ['a', 'b', 'c'],
    ];
    $stack = HandlerStack::create(new MockHandler([$reply('« Nous ouvrons à 6 h. »'), $reply(json_encode($feedback))]));
    $stack->push(Middleware::history($history));
    $claude = new ClaudeClient(new GuzzleClient(['handler' => $stack]));

    expect((new ClaudeExaminer($claude))->reply($task, [['role' => 'candidate', 'text' => 'Vos horaires ?']]))->toBe('Nous ouvrons à 6 h.');
    $user = speaker();
    $sub = EoSubmission::create(['uuid' => (string) Str::uuid(), 'user_id' => $user->id, 'eo_task_id' => $task->id, 'context' => 'practice',
        'turns_json' => turns(), 'speaking_seconds' => 200, 'word_count' => 12, 'confidence' => 0.5]);
    expect((new ClaudeSpeakingGrader($claude))->grade($sub->load('task'), 'fr')['feedback']['score_20'])->toBe(13);

    $turnBody = json_decode((string) $history[0]['request']->getBody(), true);
    expect($turnBody['output_config'])->toBe(['effort' => 'low'])
        ->and($turnBody['messages'][0]['content'])->toContain('Salle ouverte de 6 h');
    $gradeBody = json_decode((string) $history[1]['request']->getBody(), true);
    expect($gradeBody['output_config']['format']['schema']['properties']['criteria']['items']['properties']['key']['enum'])->toBe(Feedback::SPEAKING_CRITERIA)
        ->and($gradeBody['messages'][0]['content'])->toContain('Confiance moyenne de la transcription : 0.50')
        ->and($gradeBody['fallbacks'])->toBe('default');
});
