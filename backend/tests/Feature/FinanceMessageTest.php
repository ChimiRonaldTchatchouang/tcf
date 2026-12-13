<?php

use App\Http\Middleware\EnsureAdmin;
use App\Jobs\SendAdminMessage;
use App\Mail\AdminMessageMail;
use App\Models\AdminAuditLog;
use App\Models\AdminMessage;
use App\Models\Pass;
use App\Models\User;
use App\Services\Messages\Audience;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    config(['cap7.offer.days' => 30, 'cap7.offer.price_xaf' => 3000]);
    $this->boss = User::create(['email' => 'chef@example.com', 'password' => 'motdepasse', 'first_name' => 'Chimi']);
    $this->boss->forceFill(['role' => 'admin'])->save();
    $mk = fn ($name, $email) => tap(User::create(['email' => $email, 'password' => 'motdepasse', 'first_name' => $name]), fn ($u) => $u->settings()->create());
    $this->awa = $mk('Awa', 'awa@example.com');     // accès en cours, 20 jours restants, a payé 2 mois
    $this->paul = $mk('Paul', 'paul@example.com');  // accès qui se termine dans 3 jours
    $this->lea = $mk('Léa', 'lea@example.com');     // accès expiré il y a 5 jours
    $this->max = $mk('Max', 'max@example.com');     // jamais payé

    $pass = fn ($u, $start, $end, $amount = 3000, $extra = []) => Pass::query()->create([
        'user_id' => $u->id, 'user_email' => $u->email, 'amount_xaf' => $amount, 'starts_at' => $start, 'ends_at' => $end, ...$extra,
    ]);
    $pass($this->awa, now()->subDays(40), now()->subDays(10));
    $pass($this->awa, now()->subDays(10), now()->addDays(20));
    $pass($this->paul, now()->subDays(27), now()->addDays(3));
    $pass($this->lea, now()->subDays(35), now()->subDays(5));
    $pass($this->max, now()->subDays(2), now()->addDays(28), 3000, ['revoked_at' => now()]); // erreur, retiré
});

function boss()
{
    return test()->actingAs(test()->boss)->withSession([EnsureAdmin::SESSION_KEY => now()->getTimestamp()]);
}

it('refuse la comptabilité, les abonnements et les e-mails sans code admin', function () {
    foreach (['/api/v1/admin/finances', '/api/v1/admin/finances/learners', '/api/v1/admin/subscriptions', '/api/v1/admin/messages'] as $url) {
        $this->actingAs($this->boss)->getJson($url)->assertForbidden();
        $this->actingAs($this->awa)->getJson($url)->assertForbidden();
    }
});

it('calcule la recette sans les pass retirés', function () {
    boss()->getJson('/api/v1/admin/finances')->assertOk()
        ->assertJsonPath('summary.total_xaf', 12000)
        ->assertJsonPath('summary.passes', 4)
        ->assertJsonPath('summary.paying_learners', 3)
        ->assertJsonPath('summary.per_learner_xaf', 4000)
        ->assertJsonPath('summary.refunded_xaf', 3000)
        ->assertJsonPath('summary.active', 2)
        ->assertJsonPath('summary.expiring_7d', 1)
        ->assertJsonCount(12, 'series')
        ->assertJsonPath('series.11.amount_xaf', fn ($v) => $v > 0);
});

it('donne les chiffres par apprenant, comptes supprimés compris', function () {
    $res = boss()->getJson('/api/v1/admin/finances/learners')->assertOk();
    expect($res->json('data.0.email'))->toBe('awa@example.com')
        ->and($res->json('data.0.total_xaf'))->toBe(6000)
        ->and($res->json('data.0.passes'))->toBe(2)
        ->and($res->json('data.0.days_left'))->toBe(20);

    $this->lea->delete();
    expect(Pass::query()->where('user_email', 'lea@example.com')->count())->toBe(1);
    $res = boss()->getJson('/api/v1/admin/finances/learners?q=lea')->assertOk()->assertJsonCount(1, 'data');
    expect($res->json('data.0.user'))->toBeNull()->and($res->json('data.0.total_xaf'))->toBe(3000);
    boss()->getJson('/api/v1/admin/finances')->assertJsonPath('summary.total_xaf', 12000);
});

it('liste les abonnements en cours, qui expirent et expirés avec les jours restants', function () {
    $res = boss()->getJson('/api/v1/admin/subscriptions')->assertOk()
        ->assertJsonPath('counts.active', 2)->assertJsonPath('counts.expiring', 1)->assertJsonPath('counts.expired', 1);
    expect(collect($res->json('data'))->pluck('days_left', 'user.email')->all())
        ->toBe(['paul@example.com' => 3, 'awa@example.com' => 20]);
    expect($res->json('data.1.since'))->not->toBeNull();

    boss()->getJson('/api/v1/admin/subscriptions?state=expiring')->assertJsonCount(1, 'data')->assertJsonPath('data.0.state', 'expiring');
    boss()->getJson('/api/v1/admin/subscriptions?state=expired')->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.email', 'lea@example.com')->assertJsonPath('data.0.days_left', -5);
});

it('exporte le journal des pass en CSV', function () {
    $res = boss()->get('/api/v1/admin/finances/export')->assertOk();
    $csv = $res->streamedContent();
    expect($csv)->toContain('Montant (FCFA)')->toContain('awa@example.com')->and(substr_count($csv, "\n"))->toBe(6);
});

it('enregistre le montant reçu à l’activation manuelle, 0 pour un accès offert', function () {
    Mail::fake();
    boss()->postJson("/api/v1/admin/users/{$this->max->id}/access", ['amount_xaf' => 0])->assertCreated();
    expect(Pass::query()->where('user_id', $this->max->id)->whereNull('revoked_at')->value('amount_xaf'))->toBe(0);
    boss()->getJson('/api/v1/admin/finances')->assertJsonPath('summary.offered', 1)->assertJsonPath('summary.total_xaf', 12000);
    boss()->getJson("/api/v1/admin/users/{$this->awa->id}")->assertOk()->assertJsonCount(2, 'passes');
});

it('donne la taille de chaque groupe, sans suspendus, admins ni désabonnés', function () {
    $this->paul->settings()->update(['email_news' => false]);
    boss()->getJson('/api/v1/admin/messages')->assertOk()
        ->assertJsonPath('audiences.all', 3)
        ->assertJsonPath('audiences.active', 1)
        ->assertJsonPath('audiences.expiring', 0)
        ->assertJsonPath('audiences.expired', 1)
        ->assertJsonPath('audiences.none', 1);
});

it('prévisualise un e-mail personnalisé', function () {
    $res = boss()->postJson('/api/v1/admin/messages/preview', [
        'audience' => 'user', 'user_id' => $this->awa->id, 'subject' => 'Bravo {prenom}', 'body' => "Salut {prenom},\n\nBonne séance <b>!</b>", 'cta' => 'exams',
    ])->assertOk()->assertJsonPath('recipients', 1)->assertJsonPath('subject', 'Bravo Awa');
    expect($res->json('html'))->toContain('Salut Awa,')->toContain('&lt;b&gt;')->toContain('/app/examens');
});

it('envoie à un apprenant, sans lien de désabonnement', function () {
    Mail::fake();
    boss()->postJson('/api/v1/admin/messages', [
        'audience' => 'user', 'user_id' => $this->awa->id, 'subject' => 'Ton accès', 'body' => 'Bonjour {prenom}',
    ])->assertCreated()->assertJsonPath('recipients', 1);

    Mail::assertQueued(AdminMessageMail::class, fn ($m) => $m->hasTo('awa@example.com') && $m->unsubscribeUrl() === null);
    Mail::assertQueuedCount(1);
    expect(DB::table('email_logs')->where('kind', 'like', 'message_%')->count())->toBe(1)
        ->and(AdminAuditLog::query()->where('action', 'message.sent')->exists())->toBeTrue();
});

it('exige de recopier le nombre de destinataires pour un envoi groupé', function () {
    Mail::fake();
    $payload = ['audience' => 'all', 'subject' => 'Nouveautés', 'body' => 'Bonjour {prenom}', 'cta' => 'app'];
    boss()->postJson('/api/v1/admin/messages', $payload)->assertUnprocessable()->assertJsonValidationErrors('confirm_count');
    boss()->postJson('/api/v1/admin/messages', [...$payload, 'confirm_count' => 99])->assertUnprocessable();

    $this->lea->forceFill(['status' => 'suspended'])->save();
    boss()->postJson('/api/v1/admin/messages', [...$payload, 'confirm_count' => 3])->assertCreated();
    Mail::assertQueuedCount(3);
    Mail::assertNotQueued(AdminMessageMail::class, fn ($m) => $m->hasTo('lea@example.com') || $m->hasTo('chef@example.com'));
    Mail::assertQueued(AdminMessageMail::class, fn ($m) => $m->hasTo('max@example.com') && str_contains((string) $m->unsubscribeUrl(), '/news'));
    expect(AdminMessage::query()->first()->recipients)->toBe(3);
});

it('ne renvoie pas deux fois le même message si la tâche est relancée', function () {
    Mail::fake();
    $message = AdminMessage::query()->create(['audience' => 'all', 'subject' => 'S', 'body' => 'B', 'cta' => 'none']);
    (new SendAdminMessage($message))->handle(app(Audience::class));
    (new SendAdminMessage($message))->handle(app(Audience::class));
    Mail::assertQueuedCount(4);
});

it('envoie un essai à l’admin seulement et désabonne des nouvelles par lien signé', function () {
    Mail::fake();
    boss()->postJson('/api/v1/admin/messages/test', ['audience' => 'all', 'subject' => 'Essai', 'body' => 'Coucou'])
        ->assertOk()->assertJsonPath('sent_to', 'chef@example.com');
    Mail::assertSent(AdminMessageMail::class, fn ($m) => $m->hasTo('chef@example.com'));

    $url = URL::signedRoute('email.unsubscribe', ['user' => $this->awa->id, 'kind' => 'news']);
    $this->get($url)->assertOk();
    expect($this->awa->settings()->first()->email_news)->toBeFalse();
});

it('valide la file : un job par message, pas d’envoi direct', function () {
    Queue::fake();
    boss()->postJson('/api/v1/admin/messages', ['audience' => 'user', 'user_id' => $this->max->id, 'subject' => 'S', 'body' => 'B'])->assertCreated();
    Queue::assertPushed(SendAdminMessage::class, 1);
});
