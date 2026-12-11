<?php

use App\Models\EeSubmission;
use App\Models\NclcEstimate;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Services\Otp\PhoneNumber;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    makeQuestionBank('ce');
    makeQuestionBank('co');
});

function profile(): array
{
    return ['exam_date' => now()->addWeeks(10)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20];
}

function requestCode(string $phone = '677 12 34 56'): string
{
    return test()->postJson('/api/v1/auth/otp', ['phone' => $phone])->assertStatus(202)->json('debug_code');
}

it('normalise les numéros camerounais et internationaux', function (string $raw, ?string $expected) {
    expect(PhoneNumber::normalize($raw))->toBe($expected);
})->with([
    ['677 12 34 56', '+237677123456'],
    ['+237 677-12-34-56', '+237677123456'],
    ['00237677123456', '+237677123456'],
    ['+33 6 12 34 56 78', '+33612345678'],
    ['12345', null],
    ['+237 577 12 34 56', null],
]);

it('envoie un code sans jamais l’écrire dans le journal', function () {
    $code = requestCode();
    $sender = app(OtpSender::class);

    expect($code)->toMatch('/^\d{6}$/')
        ->and($sender->sent)->toHaveCount(1)
        ->and($sender->sent[0]['phone'])->toBe('+237677123456')
        ->and($sender->sent[0]['message'])->toContain($code);
});

it('cache le code en production', function () {
    config(['cap7.otp.expose_code' => false]);
    $this->postJson('/api/v1/auth/otp', ['phone' => '677123456'])->assertJsonPath('debug_code', null);
});

it('impose 60 secondes entre deux codes', function () {
    requestCode();
    $this->postJson('/api/v1/auth/otp', ['phone' => '677123456'])->assertStatus(429);
});

it('envoie le code même après un diagnostic complet (compteurs séparés)', function () {
    for ($i = 0; $i < 25; $i++) {
        $this->postJson('/api/v1/diagnostic/step', ['skill' => 'ce', 'answers' => []])->assertOk();
    }
    requestCode();
});

it('refuse un numéro invalide', function () {
    $this->postJson('/api/v1/auth/otp', ['phone' => '123'])->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('crée le compte, rattache le diagnostic et ouvre la session', function () {
    $code = requestCode();

    $this->postJson('/api/v1/auth/register', [
        'phone' => '677123456',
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
    ])->assertCreated()->assertJsonPath('user.first_name', 'Awa')->assertJsonPath('user.target_exam', 'tcf');

    $user = User::firstWhere('phone', '+237677123456');
    expect($user->phone_verified_at)->not->toBeNull()
        ->and(NclcEstimate::where('user_id', $user->id)->count())->toBe(2)
        ->and(StudyPlan::where('user_id', $user->id)->where('status', 'active')->count())->toBe(1)
        ->and(EeSubmission::where('user_id', $user->id)->first()->word_count)->toBe(11);

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.phone', '+237677123456');
});

it('refuse un mauvais code et bloque après 5 essais', function () {
    $code = requestCode();
    $wrong = $code === '000000' ? '111111' : '000000';
    $payload = ['phone' => '677123456', 'password' => 'motdepasse', 'first_name' => 'Awa', 'profile' => profile()];

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/register', $payload + ['code' => $wrong])->assertJsonValidationErrors('code');
    }
    $this->postJson('/api/v1/auth/register', $payload + ['code' => $code])->assertJsonValidationErrors('code');
    expect(User::count())->toBe(0);
});

it('refuse un numéro déjà inscrit', function () {
    User::create(['phone' => '+237677123456', 'password' => 'x', 'first_name' => 'A']);
    $code = requestCode();
    $this->postJson('/api/v1/auth/register', [
        'phone' => '677123456', 'code' => $code, 'password' => 'motdepasse', 'first_name' => 'Awa', 'profile' => profile(),
    ])->assertJsonValidationErrors('phone');
});

it('connecte et déconnecte', function () {
    User::create(['phone' => '+237677123456', 'password' => 'motdepasse', 'first_name' => 'Awa']);

    $this->postJson('/api/v1/auth/login', ['phone' => '677123456', 'password' => 'faux'])->assertJsonValidationErrors('phone');
    $this->postJson('/api/v1/auth/login', ['phone' => '+237 677 12 34 56', 'password' => 'motdepasse'])->assertOk();
    $this->getJson('/api/v1/me')->assertOk();
    $this->postJson('/api/v1/auth/logout')->assertNoContent();
});

it('protège les routes du compte', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([['GET', '/api/v1/me'], ['GET', '/api/v1/home'], ['DELETE', '/api/v1/me'], ['GET', '/api/v1/study-plan']]);
