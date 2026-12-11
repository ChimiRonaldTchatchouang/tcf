<?php

use App\Mail\DailyMail;
use App\Mail\PlanMail;
use App\Mail\ReminderMail;
use App\Mail\TestMail;
use App\Models\NclcEstimate;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Support\Calendar;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    // 10 h à Douala (UTC+1) : après l'heure de l'e-mail du matin.
    $this->travelTo(CarbonImmutable::parse('2027-01-11 09:00:00', 'UTC'));
    $this->user = User::create([
        'email' => 'awa@example.com', 'password' => 'motdepasse', 'first_name' => 'Awa',
        'exam_date' => '2027-03-08', 'target_nclc' => 7, 'minutes_per_day' => 20, 'study_time' => '19:00',
    ]);
    $this->user->settings()->create();
    $this->user->forceFill(['last_active_at' => now()])->save();
    NclcEstimate::create(['user_id' => $this->user->id, 'skill_code' => 'ce', 'source' => 'diagnostic', 'score' => 380, 'score_low' => 340, 'score_high' => 420, 'nclc' => 5, 'computed_at' => now()]);
    app(AccountService::class)->regeneratePlan($this->user);
    $this->user->refresh();
});

it('rend l’e-mail du programme avec les liens Google Agenda et le fichier .ics', function () {
    $mail = (new PlanMail($this->user))->locale('fr');
    $mail->assertSeeInHtml('Awa');
    $mail->assertSeeInHtml('https://calendar.google.com/calendar/render?action=TEMPLATE', false);
    $mail->assertSeeInHtml('RRULE%3AFREQ%3DDAILY', false);
    $mail->assertHasSubject('Ton programme jusqu’au lundi 8 mars 2027');
    $mail->assertHasAttachedData(Calendar::ics($this->user, Calendar::events($this->user, $this->user->activePlan)), 'programme-cap7.ics', ['mime' => 'text/calendar']);
});

it('produit un fichier iCalendar valide', function () {
    $ics = Calendar::ics($this->user, Calendar::events($this->user, $this->user->activePlan));

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\n")
        // Première séance : ce soir 19 h à Douala = 18 h UTC, récurrente jusqu'à la veille de l'examen.
        ->toContain("DTSTART:20270111T180000Z\r\n")
        ->toContain('RRULE:FREQ=DAILY;UNTIL=20270307T225900Z')
        ->toContain("DTSTART;VALUE=DATE:20270308\r\n")
        ->toContain('UID:daily-u'.$this->user->id.'@');
    foreach (explode("\r\n", $ics) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75);
    }
});

it('télécharge le programme au format .ics', function () {
    $this->actingAs($this->user)->get('/api/v1/study-plan/calendar.ics')
        ->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
});

it('envoie l’e-mail du jour une seule fois, après 7 h locales', function () {
    Mail::fake();
    $this->travelTo(CarbonImmutable::parse('2027-01-11 05:30:00', 'UTC')); // 6 h 30 à Douala
    $this->artisan('cap7:emails')->assertSuccessful();
    Mail::assertNothingQueued();

    $this->travelTo(CarbonImmutable::parse('2027-01-11 06:15:00', 'UTC'));
    $this->artisan('cap7:emails');
    $this->artisan('cap7:emails');
    Mail::assertQueued(DailyMail::class, 1);
});

it('rend l’e-mail du jour avec un conseil et un lien de désabonnement', function () {
    $mail = (new DailyMail($this->user, '2027-01-11'))->locale('fr');
    $mail->assertSeeInHtml('Le conseil du jour');
    $mail->assertSeeInHtml('Ne plus recevoir ces e-mails');
    $mail->assertSeeInHtml('Il reste 56 jours avant ton examen.');
    expect($mail->headers()->text)->toHaveKey('List-Unsubscribe');
});

it('relance après 2 jours sans activité, à la place de l’e-mail du jour', function () {
    Mail::fake();
    $this->user->forceFill(['last_active_at' => now()->subDays(2)])->save();
    $this->artisan('cap7:emails');
    $this->artisan('cap7:emails');

    Mail::assertQueued(ReminderMail::class, fn ($m) => $m->stage === 2);
    Mail::assertQueued(ReminderMail::class, 1);
    Mail::assertNotQueued(DailyMail::class);
});

it('arrête l’e-mail du jour après une semaine d’absence', function () {
    Mail::fake();
    $this->user->forceFill(['last_active_at' => now()->subDays(8)])->save();
    $this->artisan('cap7:emails');
    Mail::assertNothingQueued();
});

it('respecte le désabonnement', function () {
    Mail::fake();
    $url = URL::signedRoute('email.unsubscribe', ['user' => $this->user->id, 'kind' => 'daily']);
    $this->get($url)->assertOk()->assertSee('C’est noté');
    $this->get(str_replace('signature=', 'signature=x', $url))->assertForbidden();

    $this->artisan('cap7:emails');
    Mail::assertNothingQueued();
});

it('accepte le désabonnement « un clic » en POST sans jeton CSRF', function () {
    $url = URL::signedRoute('email.unsubscribe', ['user' => $this->user->id, 'kind' => 'reminders']);
    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($this->user->settings()->first()->email_reminders)->toBeFalse();
});

it('envoie un e-mail de test', function () {
    Mail::fake();
    $this->artisan('cap7:mail-test', ['email' => 'awa@example.com'])->assertSuccessful();
    $this->artisan('cap7:mail-test', ['email' => 'pas-une-adresse'])->assertFailed();
    Mail::assertSent(TestMail::class, 1);
});
