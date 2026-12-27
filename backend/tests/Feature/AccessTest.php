<?php

use App\Http\Middleware\EnsureAdmin;
use App\Mail\AccessGrantedMail;
use App\Mail\ContactAckMail;
use App\Mail\ContactTeamMail;
use App\Models\AdminAuditLog;
use App\Models\ContactRequest;
use App\Models\Pass;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Mail::fake();
    Storage::fake('local');
    config(['cap7.contact.notify' => 'equipe@example.com', 'cap7.offer.days' => 30]);
    $this->boss = User::create(['email' => 'chef@example.com', 'password' => 'motdepasse', 'first_name' => 'Chimi']);
    $this->boss->forceFill(['role' => 'admin'])->save();
    $this->awa = User::create([
        'email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(8)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    $this->awa->settings()->create();
});

function verifiedBoss()
{
    return test()->actingAs(test()->boss)->withSession([EnsureAdmin::SESSION_KEY => now()->getTimestamp()]);
}

it('montre les examens verrouillés et refuse de lancer un examen sans accès complet', function () {
    makeQuestionBank('ce', 1, ['A1'], session: 1);
    $this->actingAs($this->awa)->getJson('/api/v1/exams')->assertOk()
        ->assertJsonPath('access.locked', true)
        ->assertJsonPath('access.status', 'none')
        ->assertJsonPath('access.price_xaf', 3000);
    $this->actingAs($this->awa)->postJson('/api/v1/exams/tcf-ce-s01/start')->assertStatus(402);

    grantAccess($this->awa);
    $this->actingAs($this->awa)->getJson('/api/v1/exams')->assertJsonPath('access.locked', false)->assertJsonPath('access.status', 'active');
    $this->actingAs($this->awa)->postJson('/api/v1/exams/tcf-ce-s01/start')->assertCreated();
});

it('laisse l’entraînement ouvert sans accès complet', function () {
    $this->actingAs($this->awa)->getJson('/api/v1/practice')->assertOk();
    $this->actingAs($this->awa)->getJson('/api/v1/home')->assertOk()->assertJsonPath('pass.status', 'none');
});

it('considère un accès expiré ou retiré comme verrouillé', function () {
    Pass::query()->create(['user_id' => $this->awa->id, 'starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10)]);
    expect($this->awa->hasFullAccess())->toBeFalse()->and($this->awa->accessState()['status'])->toBe('expired');

    $pass = grantAccess($this->awa);
    expect($this->awa->hasFullAccess())->toBeTrue();
    $pass->update(['revoked_at' => now()]);
    expect($this->awa->hasFullAccess())->toBeFalse();
});

it('active l’accès d’un mois depuis l’admin, prolonge, envoie l’e-mail et journalise', function () {
    $this->actingAs($this->awa)->postJson("/api/v1/admin/users/{$this->awa->id}/access")->assertForbidden();

    verifiedBoss()->postJson("/api/v1/admin/users/{$this->awa->id}/access")->assertCreated()
        ->assertJsonPath('access.status', 'active');
    $first = $this->awa->currentPass();
    expect($first->ends_at->diffInDays(now()->addDays(30)))->toBeLessThan(1)
        ->and($first->granted_by)->toBe($this->boss->id);
    Mail::assertQueued(AccessGrantedMail::class, fn ($m) => $m->hasTo('awa@example.com'));
    expect(AdminAuditLog::query()->where('action', 'access.granted')->count())->toBe(1);

    // Un second mois s'ajoute à la fin du premier.
    verifiedBoss()->postJson("/api/v1/admin/users/{$this->awa->id}/access")->assertCreated();
    expect($this->awa->passes()->max('ends_at'))->toBe($first->ends_at->copy()->addDays(30)->toDateTimeString());

    verifiedBoss()->getJson('/api/v1/admin/users?access=active')->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'awa@example.com');
    verifiedBoss()->deleteJson("/api/v1/admin/users/{$this->awa->id}/access")->assertOk()->assertJsonPath('access.status', 'none');
    expect($this->awa->fresh()->hasFullAccess())->toBeFalse();
    verifiedBoss()->getJson('/api/v1/admin/users?access=none&role=learner')->assertJsonPath('data.0.email', 'awa@example.com');
});

it('rend l’e-mail d’activation avec la signature (logo, téléphone, encouragement)', function () {
    $pass = grantAccess($this->awa);
    $html = (new AccessGrantedMail($this->awa, $pass))->render();
    expect($html)->toContain('/brand/trust-learning-mark-96.png')
        ->toContain('6 88 86 27 07')
        ->toContain('https://wa.me/237688862707')
        ->toContain('L’équipe Trust Learning')
        ->toContain('/app/examens');
    expect(collect(__('mail.signature.encouragements'))->contains(fn ($w) => str_contains($html, e($w))))->toBeTrue();
});

it('reçoit une preuve de paiement par le formulaire, avec capture, et prévient l’équipe', function () {
    $this->post('/contact', [
        'kind' => 'payment', 'name' => 'Awa Ndiaye', 'email' => 'AWA@example.com', 'payer_phone' => '690 00 00 00',
        'transaction_ref' => 'PP261213.1234', 'proof' => UploadedFile::fake()->image('preuve.jpg'),
    ])->assertRedirect('/contact')->assertSessionHas('sent', 'payment');

    $r = ContactRequest::query()->sole();
    expect($r->kind)->toBe('payment')->and($r->user_id)->toBe($this->awa->id)
        ->and($r->amount_xaf)->toBe(3000)->and($r->email)->toBe('awa@example.com');
    Storage::disk('local')->assertExists($r->proof_path);
    Mail::assertQueued(ContactTeamMail::class, fn ($m) => $m->hasTo('equipe@example.com'));
    Mail::assertQueued(ContactAckMail::class, fn ($m) => $m->hasTo('awa@example.com'));

    $this->get('/contact')->assertOk()->assertSee('Preuve reçue, merci');
});

it('valide le formulaire selon le sujet et ignore les robots', function () {
    $this->post('/contact', ['kind' => 'payment', 'name' => 'Awa'])->assertSessionHasErrors(['email', 'payer_phone']);
    $this->post('/contact', ['kind' => 'question', 'name' => 'Awa'])->assertSessionHasErrors(['message'])->assertSessionDoesntHaveErrors(['email', 'payer_phone']);
    $this->post('/contact', ['kind' => 'question', 'name' => 'Awa', 'message' => 'Bonjour', 'proof' => UploadedFile::fake()->create('x.exe', 10)])
        ->assertSessionHasErrors(['proof']);

    $this->post('/contact', ['kind' => 'question', 'name' => 'Robot', 'message' => 'spam', 'website' => 'http://spam'])->assertRedirect('/contact');
    expect(ContactRequest::query()->count())->toBe(0);

    $this->post('/contact', ['kind' => 'question', 'name' => 'Awa', 'message' => 'Le TEF arrive quand ?'])->assertSessionHas('sent', 'question');
    expect(ContactRequest::query()->sole()->kind)->toBe('question');
});

it('note le contact de l’assistant WhatsApp puis ouvre WhatsApp vers notre numéro', function () {
    $res = $this->post('/whatsapp', ['name' => 'Paul', 'phone' => '677 11 22 33', 'need' => 'pay']);
    $res->assertRedirect();
    expect($res->headers->get('Location'))->toStartWith('https://wa.me/237688862707?text=')
        ->toContain(rawurlencode('Paul'));
    $r = ContactRequest::query()->sole();
    expect($r->kind)->toBe('whatsapp')->and($r->phone)->toBe('677 11 22 33');
    Mail::assertQueued(ContactTeamMail::class);
    Mail::assertNotQueued(ContactAckMail::class);

    $this->post('/whatsapp', ['name' => 'Paul', 'phone' => '677', 'need' => 'autre'])->assertSessionHasErrors(['phone', 'need']);
});

it('liste les demandes, active l’accès depuis une preuve, montre la capture et clôt une question', function () {
    $proof = UploadedFile::fake()->image('preuve.png')->store('proofs', 'local');
    $pay = ContactRequest::query()->create(['kind' => 'payment', 'name' => 'Awa', 'email' => 'awa@example.com', 'payer_phone' => '690000000', 'amount_xaf' => 3000, 'proof_path' => $proof]);
    $orphan = ContactRequest::query()->create(['kind' => 'payment', 'name' => 'Inconnu', 'email' => 'personne@example.com', 'payer_phone' => '690000001']);
    $question = ContactRequest::query()->create(['kind' => 'question', 'name' => 'Paul', 'message' => 'Bonjour']);

    $this->actingAs($this->awa)->getJson('/api/v1/admin/requests')->assertForbidden();
    verifiedBoss()->getJson('/api/v1/admin/requests')->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonPath('counts.payment', 2)
        ->assertJsonPath('data.2.user.email', 'awa@example.com')
        ->assertJsonPath('data.2.has_proof', true);
    verifiedBoss()->get("/api/v1/admin/requests/{$pay->id}/proof")->assertOk();

    verifiedBoss()->postJson("/api/v1/admin/requests/{$orphan->id}/approve")->assertUnprocessable();
    verifiedBoss()->postJson("/api/v1/admin/requests/{$question->id}/approve")->assertUnprocessable();

    verifiedBoss()->postJson("/api/v1/admin/requests/{$pay->id}/approve")->assertOk()
        ->assertJsonPath('request.status', 'done')->assertJsonPath('request.user.access.status', 'active');
    expect($this->awa->currentPass()->contact_request_id)->toBe($pay->id);
    Mail::assertQueued(AccessGrantedMail::class);
    verifiedBoss()->postJson("/api/v1/admin/requests/{$pay->id}/approve")->assertUnprocessable();

    // Paiement d'une personne sans compte : l'admin choisit le compte à activer.
    verifiedBoss()->postJson("/api/v1/admin/requests/{$orphan->id}/approve", ['user_id' => $this->awa->id])->assertOk();

    verifiedBoss()->postJson("/api/v1/admin/requests/{$question->id}/close", ['status' => 'done'])->assertOk()->assertJsonPath('request.status', 'done');
    verifiedBoss()->getJson('/api/v1/admin/requests')->assertJsonCount(0, 'data');
    verifiedBoss()->getJson('/api/v1/admin/requests?status=all&kind=question')->assertJsonCount(1, 'data');
});
