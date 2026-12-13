<?php

use App\Mail\OtpCodeMail;
use App\Mail\PlanMail;
use App\Models\EeSubmission;
use App\Models\NclcEstimate;
use App\Models\StudyPlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    makeQuestionBank('ce');
    makeQuestionBank('co');
    Mail::fake();
    config(['mail.default' => 'log']); // comme sur staging avant Resend : le code revient dans la réponse
});

function profile(): array
{
    return ['exam_date' => now()->addWeeks(10)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20];
}

function requestCode(string $email = 'Awa@Example.com'): string
{
    return test()->postJson('/api/v1/auth/otp', ['email' => $email])->assertStatus(202)->json('debug_code');
}

it('envoie le code par e-mail, à l’adresse normalisée', function () {
    $code = requestCode();

    expect($code)->toMatch('/^\d{6}$/');
    Mail::assertSent(OtpCodeMail::class, fn ($mail) => $mail->hasTo('awa@example.com') && $mail->code === $code);
});

it('cache le code dès que les e-mails partent vraiment', function () {
    config(['mail.default' => 'resend']);
    $this->postJson('/api/v1/auth/otp', ['email' => 'awa@example.com'])->assertStatus(202)->assertJsonPath('debug_code', null);
});

it('cache le code en production', function () {
    config(['cap7.otp.expose_code' => false, 'mail.default' => 'log']);
    $this->postJson('/api/v1/auth/otp', ['email' => 'awa@example.com'])->assertJsonPath('debug_code', null);
});

it('impose 60 secondes entre deux codes', function () {
    requestCode();
    $this->postJson('/api/v1/auth/otp', ['email' => 'awa@example.com'])->assertStatus(429)->assertJsonValidationErrors('email');
});

it('envoie le code même après un diagnostic complet (compteurs séparés)', function () {
    for ($i = 0; $i < 25; $i++) {
        $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => []])->assertOk();
    }
    requestCode();
});

it('refuse une adresse invalide', function () {
    $this->postJson('/api/v1/auth/otp', ['email' => 'awa@'])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('crée le compte, rattache le diagnostic, ouvre la session et envoie le programme', function () {
    $code = requestCode();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'awa@example.com',
        'code' => $code,
        'password' => 'motdepasse',
        'first_name' => 'Awa',
        'profile' => profile(),
        'diagnostic' => [
            'answers' => [
                'co' => [['item' => 'test-co-B1-1', 'choice' => 'A'], ['item' => 'test-co-B2-1', 'choice' => 'A']],
                'ce' => [['item' => 'test-ce-B1-1', 'choice' => 'B']],
            ],
            'writing' => 'Salut Paul, je fais du football le samedi avec mes collègues.',
        ],
    ])->assertCreated()->assertJsonPath('user.first_name', 'Awa')->assertJsonPath('user.target_exam', 'tcf')->assertJsonPath('user.study_time', '19:00');

    $user = User::firstWhere('email', 'awa@example.com');
    expect($user->email_verified_at)->not->toBeNull()
        ->and(NclcEstimate::where('user_id', $user->id)->count())->toBe(2)
        ->and(StudyPlan::where('user_id', $user->id)->where('status', 'active')->count())->toBe(1)
        ->and(EeSubmission::where('user_id', $user->id)->first()->word_count)->toBe(11);

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', 'awa@example.com');
    Mail::assertQueued(PlanMail::class, fn ($mail) => $mail->hasTo('awa@example.com') && $mail->welcome);
});

it('refuse un mauvais code et bloque après 5 essais', function () {
    $code = requestCode();
    $wrong = $code === '000000' ? '111111' : '000000';
    $payload = ['email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa', 'profile' => profile()];

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/register', $payload + ['code' => $wrong])->assertJsonValidationErrors('code');
    }
    $this->postJson('/api/v1/auth/register', $payload + ['code' => $code])->assertJsonValidationErrors('code');
    expect(User::count())->toBe(0);
});

it('refuse une adresse déjà inscrite', function () {
    User::create(['email' => 'awa@example.com', 'password' => 'x', 'first_name' => 'A']);
    $code = requestCode();
    $this->postJson('/api/v1/auth/register', [
        'email' => 'AWA@example.com', 'code' => $code, 'password' => 'motdepasse', 'first_name' => 'Awa', 'profile' => profile(),
    ])->assertJsonValidationErrors('email');
});

it('connecte et déconnecte', function () {
    User::create(['email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa']);

    $this->postJson('/api/v1/auth/login', ['email' => 'awa@example.com', 'password' => 'faux'])->assertJsonValidationErrors('email');
    $this->postJson('/api/v1/auth/login', ['email' => ' Awa@Example.com ', 'password' => 'motdepasse'])->assertOk();
    $this->getJson('/api/v1/me')->assertOk();
    $this->postJson('/api/v1/auth/logout')->assertNoContent();
});

it('protège les routes du compte', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([['GET', '/api/v1/me'], ['GET', '/api/v1/home'], ['DELETE', '/api/v1/me'], ['GET', '/api/v1/study-plan'], ['GET', '/api/v1/study-plan/calendar.ics']]);

it('crée le compte sans objectif ni diagnostic et envoie un e-mail de bienvenue', function () {
    $code = requestCode();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'awa@example.com',
        'code' => $code,
        'password' => 'motdepasse',
        'first_name' => 'Awa',
    ])->assertCreated()->assertJsonPath('user.exam_date', null)->assertJsonPath('user.target_nclc', 7);

    $user = User::query()->where('email', 'awa@example.com')->firstOrFail();
    expect($user->minutes_per_day)->toBe(20)->and($user->activePlan)->toBeNull();
    Mail::assertQueued(PlanMail::class, function (PlanMail $mail) {
        $html = $mail->render();

        return $mail->locale === 'fr' && str_contains($html, __('mail.plan.cta_test', [], 'fr'))
            && ! str_contains($html, __('mail.plan.scores', [], 'fr'));
    });
    $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('plan', null)->assertJsonPath('days_left', null);
});

it('enregistre le test de niveau fait après l’inscription et envoie le programme', function () {
    $user = User::create(['email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa']);
    $user->settings()->create();

    $this->actingAs($user)->postJson('/api/v1/me/diagnostic', [
        'profile' => profile(),
        'diagnostic' => [
            'answers' => [
                'co' => [['item' => 'test-co-B1-1', 'choice' => 'A']],
                'ce' => [['item' => 'test-ce-B1-1', 'choice' => 'B']],
            ],
            'writing' => null,
        ],
    ])->assertOk()->assertJsonPath('user.exam_date', profile()['exam_date']);

    expect(NclcEstimate::query()->where('user_id', $user->id)->count())->toBe(2)
        ->and($user->fresh()->activePlan)->not->toBeNull();
    Mail::assertQueued(PlanMail::class, fn (PlanMail $mail) => $mail->welcome === false);
});

it('refuse le test de niveau sans session', function () {
    $this->postJson('/api/v1/me/diagnostic', ['profile' => profile(), 'diagnostic' => ['answers' => ['co' => [], 'ce' => []]]])
        ->assertUnauthorized();
});
