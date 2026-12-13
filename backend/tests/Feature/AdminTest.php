<?php

use App\Http\Middleware\EnsureAdmin;
use App\Jobs\GradeEeSubmission;
use App\Mail\OtpCodeMail;
use App\Models\AdminAuditLog;
use App\Models\Answer;
use App\Models\EeSubmission;
use App\Models\NclcEstimate;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = adminUser('chef@example.com');
    $this->awa = User::create([
        'email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addDays(20)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $this->awa->forceFill(['last_active_at' => now()])->save();
});

function adminUser(string $email): User
{
    $u = User::create(['email' => $email, 'password' => 'motdepasse', 'first_name' => 'Chimi']);
    $u->forceFill(['role' => 'admin'])->save();

    return $u;
}

/** Admin connecté et code e-mail déjà vérifié dans la session. */
function asVerifiedAdmin(?User $admin = null)
{
    return test()->actingAs($admin ?? test()->admin)->withSession([EnsureAdmin::SESSION_KEY => now()->getTimestamp()]);
}

it('refuse l’espace admin à un candidat et à un visiteur', function () {
    $this->getJson('/api/v1/admin/overview')->assertUnauthorized();
    $this->actingAs($this->awa)->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('reason', 'not_admin');
    $this->actingAs($this->awa)->getJson('/api/v1/admin/session')->assertOk()->assertJsonPath('admin', false);
    $this->actingAs($this->awa)->postJson('/api/v1/admin/auth/code')->assertForbidden();
});

it('demande le code e-mail avant d’ouvrir l’espace admin, puis l’ouvre', function () {
    Mail::fake();
    config(['mail.default' => 'log']);
    $this->actingAs($this->admin)->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('reason', 'verify');
    $this->actingAs($this->admin)->getJson('/api/v1/admin/session')->assertJsonPath('admin', true)->assertJsonPath('verified', false);

    $code = $this->actingAs($this->admin)->postJson('/api/v1/admin/auth/code')->assertStatus(202)->json('debug_code');
    Mail::assertSent(OtpCodeMail::class, fn ($m) => $m->hasTo('chef@example.com') && $m->purpose === 'admin');

    $this->actingAs($this->admin)->postJson('/api/v1/admin/auth/verify', ['code' => $code === '000000' ? '111111' : '000000'])->assertUnprocessable();
    $this->actingAs($this->admin)->postJson('/api/v1/admin/auth/verify', ['code' => $code])->assertOk();
    $this->actingAs($this->admin)->getJson('/api/v1/admin/overview')->assertOk();
    expect(AdminAuditLog::where('action', 'admin.verified')->count())->toBe(1);

    $this->actingAs($this->admin)->postJson('/api/v1/admin/auth/lock')->assertNoContent();
    $this->actingAs($this->admin)->getJson('/api/v1/admin/overview')->assertForbidden();
});

it('ne laisse pas un code d’inscription ouvrir l’espace admin', function () {
    Mail::fake();
    config(['mail.default' => 'log']);
    $signup = $this->postJson('/api/v1/auth/otp', ['email' => 'chef@example.com'])->json('debug_code');
    $this->actingAs($this->admin)->postJson('/api/v1/admin/auth/verify', ['code' => $signup])->assertUnprocessable();
});

it('expire la vérification admin après le délai prévu', function () {
    $this->actingAs($this->admin)->withSession([EnsureAdmin::SESSION_KEY => now()->subMinutes(241)->getTimestamp()])
        ->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('reason', 'verify');
});

it('donne la vue d’ensemble : chiffres, courbes, NCLC et alertes', function () {
    NclcEstimate::create(['user_id' => $this->awa->id, 'skill_code' => 'ce', 'source' => 'diagnostic', 'score' => 300, 'score_low' => 260, 'score_high' => 340, 'nclc' => 5, 'computed_at' => now()->subDays(10)]);
    NclcEstimate::create(['user_id' => $this->awa->id, 'skill_code' => 'ce', 'source' => 'exam', 'score' => 460, 'score_low' => 440, 'score_high' => 480, 'nclc' => 7, 'computed_at' => now()]);
    Cache::forever('cap7:heartbeat', now()->toIso8601String());

    asVerifiedAdmin()->getJson('/api/v1/admin/overview')
        ->assertOk()
        ->assertJsonPath('kpis.users.total', 1) // les admins ne comptent pas comme candidats
        ->assertJsonPath('kpis.active.today', 1)
        ->assertJsonPath('skills.ce.at_target', 1)
        ->assertJsonPath('skills.ce.distribution.7', 1)
        ->assertJsonPath('progression.ce.avg_gain', 2)
        ->assertJsonPath('alerts.cron_stale', false)
        ->assertJsonCount(30, 'series');
});

it('liste, cherche et filtre les candidats', function () {
    User::create(['email' => 'paul@example.com', 'password' => 'motdepasse', 'first_name' => 'Paul', 'exam_date' => now()->addDays(80)->toDateString()]);

    asVerifiedAdmin()->getJson('/api/v1/admin/users?q=AWA')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'awa@example.com');
    asVerifiedAdmin()->getJson('/api/v1/admin/users?exam_within=30&role=learner')->assertJsonCount(1, 'data');
    asVerifiedAdmin()->getJson('/api/v1/admin/users?activity=never')->assertJsonPath('meta.total', 2); // Paul et l’admin
    asVerifiedAdmin()->getJson('/api/v1/admin/users?q=%25')->assertJsonCount(0, 'data'); // le joker SQL est échappé
});

it('ouvre une fiche candidat et trace la consultation', function () {
    asVerifiedAdmin()->getJson("/api/v1/admin/users/{$this->awa->id}")
        ->assertOk()->assertJsonPath('user.email', 'awa@example.com')->assertJsonPath('totals.answers', 0);
    expect(AdminAuditLog::where('action', 'user.viewed')->where('target_id', (string) $this->awa->id)->exists())->toBeTrue();
});

it('suspend un compte : connexion refusée, session coupée ; puis le réactive', function () {
    asVerifiedAdmin()->postJson("/api/v1/admin/users/{$this->awa->id}/suspend", ['reason' => 'paiement contesté'])
        ->assertOk()->assertJsonPath('user.status', 'suspended');

    $this->actingAs($this->awa->fresh())->getJson('/api/v1/home')->assertForbidden()->assertJsonPath('reason', 'suspended');

    asVerifiedAdmin()->postJson("/api/v1/admin/users/{$this->awa->id}/reactivate")->assertOk()->assertJsonPath('user.status', 'active');
    expect(AdminAuditLog::pluck('action')->all())->toContain('user.suspended', 'user.reactivated');
});

it('refuse la connexion d’un compte suspendu', function () {
    $this->awa->forceFill(['status' => 'suspended', 'suspended_at' => now()])->save();
    $this->postJson('/api/v1/auth/login', ['email' => 'awa@example.com', 'password' => 'motdepasse'])
        ->assertForbidden()->assertJsonValidationErrors('email');
    expect(auth()->check())->toBeFalse();
});

it('supprime un compte seulement avec l’adresse retapée, jamais le sien', function () {
    asVerifiedAdmin()->deleteJson("/api/v1/admin/users/{$this->awa->id}", ['confirm_email' => 'autre@example.com'])->assertUnprocessable();
    asVerifiedAdmin()->deleteJson("/api/v1/admin/users/{$this->admin->id}", ['confirm_email' => 'chef@example.com'])->assertUnprocessable();
    asVerifiedAdmin()->deleteJson("/api/v1/admin/users/{$this->awa->id}", ['confirm_email' => 'AWA@example.com'])->assertNoContent();

    expect(User::find($this->awa->id))->toBeNull()
        ->and(AdminAuditLog::where('action', 'user.deleted')->value('target_label'))->toBe('awa@example.com');
});

it('montre les sessions, les questions avec réponse et statistiques, et le calibrage', function () {
    config(['cap7.admin.calibration_min_answers' => 3]);
    makeQuestionBank('ce', 1, ['A1', 'C2'], session: 1);
    $easyC2 = Question::where('ref', 'test-ce-s1-C2-1')->first();
    foreach (range(1, 4) as $i) {
        Answer::create(['client_uuid' => (string) Str::uuid(), 'user_id' => $this->awa->id, 'question_id' => $easyC2->id, 'context' => 'practice',
            'choice' => 'A', 'is_correct' => true, 'time_ms' => 20000, 'answered_at' => now()]);
    }

    asVerifiedAdmin()->getJson('/api/v1/admin/content/sessions?skill=ce')
        ->assertOk()->assertJsonPath('data.0.id', 'tcf-ce-s01')->assertJsonPath('data.0.items', 2)
        ->assertJsonPath('data.0.flagged', 1)->assertJsonPath('data.0.use', 'exam');
    asVerifiedAdmin()->getJson('/api/v1/admin/content/sessions/tcf-ce-s01')
        ->assertOk()->assertJsonPath('questions.1.choices.0.correct', true)
        ->assertJsonPath('questions.1.stats.answers', 4)->assertJsonPath('questions.1.stats.avg_seconds', 20)
        ->assertJsonPath('questions.1.stats.flag', 'too_easy');
    asVerifiedAdmin()->getJson('/api/v1/admin/content/calibration')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ref', 'test-ce-s1-C2-1');
});

it('montre la file de correction, le coût estimé, sans jamais renvoyer la clé', function () {
    config(['cap7.ai.key' => 'sk-ant-secret-de-test']);
    EeSubmission::create(['uuid' => (string) Str::uuid(), 'user_id' => $this->awa->id, 'context' => 'practice', 'text' => 'Bonjour', 'word_count' => 1,
        'status' => 'done', 'score_20' => 12, 'model' => 'claude-opus-5-5', 'input_tokens' => 1_000_000, 'output_tokens' => 100_000, 'graded_at' => now()]);
    EeSubmission::create(['uuid' => (string) Str::uuid(), 'user_id' => $this->awa->id, 'context' => 'practice', 'text' => 'Salut', 'word_count' => 1,
        'status' => 'failed', 'error' => 'unavailable']);

    $response = asVerifiedAdmin()->getJson('/api/v1/admin/ai')->assertOk()
        ->assertJsonPath('provider.key_configured', true)
        ->assertJsonPath('queues.ee.failed', 1)
        ->assertJsonPath('failed_reasons.unavailable', 1)
        ->assertJsonPath('cost.month_usd', 6); // 1 M en entrée à 4 $ + 0,1 M en sortie à 20 $
    expect($response->getContent())->not->toContain('sk-ant');

    asVerifiedAdmin()->getJson('/api/v1/admin/ai/submissions?kind=ee&status=failed')->assertOk()->assertJsonCount(1, 'data');
});

it('relance les corrections en échec, sauf sans clé IA', function () {
    Queue::fake();
    $failed = EeSubmission::create(['uuid' => (string) Str::uuid(), 'user_id' => $this->awa->id, 'context' => 'practice', 'text' => 'Bonjour à tous', 'word_count' => 3,
        'status' => 'failed', 'error' => 'unavailable']);

    config(['cap7.ai.driver' => 'claude', 'cap7.ai.key' => null]);
    asVerifiedAdmin()->postJson('/api/v1/admin/ai/retry', ['kind' => 'ee', 'all_failed' => true])->assertStatus(409);

    config(['cap7.ai.key' => 'sk-ant-test']);
    asVerifiedAdmin()->postJson('/api/v1/admin/ai/retry', ['kind' => 'ee', 'ids' => [$failed->id]])->assertOk()->assertJsonPath('retried', 1);
    expect($failed->fresh()->status)->toBe('queued');
    Queue::assertPushed(GradeEeSubmission::class);
});

it('montre le journal des e-mails', function () {
    DB::table('email_logs')->insert(['user_id' => $this->awa->id, 'kind' => 'daily', 'sent_on' => now()->toDateString(), 'created_at' => now()]);
    asVerifiedAdmin()->getJson('/api/v1/admin/emails')->assertOk()
        ->assertJsonPath('summary.today', 1)->assertJsonPath('data.0.user.email', 'awa@example.com')->assertJsonCount(14, 'series');
});

it('montre la santé du système et relance ou supprime une tâche échouée', function () {
    DB::table('failed_jobs')->insert(['uuid' => 'abc-123', 'connection' => 'database', 'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Jobs\\GradeEeSubmission']), 'exception' => "RuntimeException: boom\n#0 trace", 'failed_at' => now()]);

    asVerifiedAdmin()->getJson('/api/v1/admin/system')->assertOk()
        ->assertJsonPath('heartbeat.stale', true)
        ->assertJsonPath('queue.failed', 1)
        ->assertJsonPath('failed_jobs.0.error', 'RuntimeException: boom');
    asVerifiedAdmin()->deleteJson('/api/v1/admin/system/failed-jobs/abc-123')->assertNoContent();
    expect(DB::table('failed_jobs')->count())->toBe(0);
    asVerifiedAdmin()->postJson('/api/v1/admin/system/failed-jobs/abc-123/retry')->assertNotFound();
});

it('ajoute et retire un admin, jamais soi-même, et tient le journal d’audit', function () {
    asVerifiedAdmin()->postJson('/api/v1/admin/admins', ['email' => 'inconnu@example.com'])->assertUnprocessable();
    asVerifiedAdmin()->postJson('/api/v1/admin/admins', ['email' => 'Awa@example.com'])->assertCreated();
    expect($this->awa->fresh()->isAdmin())->toBeTrue();
    asVerifiedAdmin()->getJson('/api/v1/admin/admins')->assertJsonCount(2, 'data');

    asVerifiedAdmin()->deleteJson("/api/v1/admin/admins/{$this->admin->id}")->assertUnprocessable();
    asVerifiedAdmin()->deleteJson("/api/v1/admin/admins/{$this->awa->id}")->assertNoContent();
    expect($this->awa->fresh()->isAdmin())->toBeFalse();

    asVerifiedAdmin()->getJson('/api/v1/admin/audit?action=admin.granted')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.admin', 'chef@example.com');
});

it('crée le premier admin depuis le terminal', function () {
    $this->artisan('cap7:admin', ['email' => 'AWA@example.com'])->assertSuccessful();
    expect($this->awa->fresh()->role)->toBe('admin');
    $this->artisan('cap7:admin', ['email' => 'personne@example.com'])->assertFailed();
});

it('ne permet pas de devenir admin par le profil', function () {
    $this->actingAs($this->awa)->patchJson('/api/v1/me', ['role' => 'admin', 'status' => 'active'])->assertOk();
    expect($this->awa->fresh()->role)->toBe('learner');
});
