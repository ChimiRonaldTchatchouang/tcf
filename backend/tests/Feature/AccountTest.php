<?php

use App\Models\NclcEstimate;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Account\AccountService;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::create([
        'phone' => '+237677123456', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => now()->addWeeks(8)->toDateString(), 'target_nclc' => 7, 'minutes_per_day' => 20,
    ]);
    NclcEstimate::create(['user_id' => $this->user->id, 'skill_code' => 'ce', 'source' => 'diagnostic', 'score' => 380, 'score_low' => 340, 'score_high' => 420, 'nclc' => 5, 'computed_at' => now()]);
    app(AccountService::class)->regeneratePlan($this->user);
});

it('renvoie l’accueil complet en un appel', function () {
    $this->actingAs($this->user)->getJson('/api/v1/home')
        ->assertOk()
        ->assertJsonPath('first_name', 'Awa')
        ->assertJsonPath('skills.ce.nclc', 5)
        ->assertJsonPath('skills.co', null)
        ->assertJsonPath('today.minutes', 20)
        ->assertJsonPath('plan.weeks', 8)
        ->assertJsonPath('pass.status', 'trial');
});

it('recalcule la feuille de route quand la date change', function () {
    $this->actingAs($this->user)->patchJson('/api/v1/me', ['exam_date' => now()->addWeeks(20)->toDateString()])->assertOk();

    expect(StudyPlan::where('user_id', $this->user->id)->where('status', 'active')->first()->weeks)->toBe(20)
        ->and(StudyPlan::where('user_id', $this->user->id)->count())->toBe(2);
});

it('enregistre les réglages de sons', function () {
    $this->actingAs($this->user)->patchJson('/api/v1/me', ['settings' => ['sounds' => false]])
        ->assertJsonPath('user.settings.sounds', false)
        ->assertJsonPath('user.settings.haptics', true);
});

it('renvoie la feuille de route', function () {
    $this->actingAs($this->user)->getJson('/api/v1/study-plan')->assertOk()->assertJsonPath('weeks', 8);
});

it('supprime réellement le compte et ses données', function () {
    $this->actingAs($this->user)->deleteJson('/api/v1/me')->assertNoContent();

    expect(User::count())->toBe(0)
        ->and(NclcEstimate::count())->toBe(0)
        ->and(StudyPlan::count())->toBe(0);
});
