<?php

namespace App\Providers;

use App\Services\Speaking\ClaudeExaminer;
use App\Services\Speaking\ClaudeSpeakingGrader;
use App\Services\Speaking\Examiner;
use App\Services\Speaking\FakeSpeaking;
use App\Services\Speaking\SpeakingGrader;
use App\Services\Writing\ClaudeWritingGrader;
use App\Services\Writing\FakeWritingGrader;
use App\Services\Writing\WritingGrader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // La correction factice n'est jamais servie en production, même mal configurée.
        $this->app->bind(WritingGrader::class, fn ($app) => config('cap7.ai.driver') === 'fake' && ! $app->isProduction()
            ? new FakeWritingGrader
            : $app->make(ClaudeWritingGrader::class));
        $fake = fn ($app) => config('cap7.ai.driver') === 'fake' && ! $app->isProduction();
        $this->app->bind(SpeakingGrader::class, fn ($app) => $fake($app) ? new FakeSpeaking : $app->make(ClaudeSpeakingGrader::class));
        $this->app->bind(Examiner::class, fn ($app) => $fake($app) ? new FakeSpeaking : $app->make(ClaudeExaminer::class));
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$request->ip()),
            Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email'))),
        ]);

        // Code e-mail de l'espace admin : 1 envoi par minute, 5 essais de saisie par tranche de 10 minutes.
        RateLimiter::for('admin-code', fn (Request $request) => [
            Limit::perMinute(1)->by('admin-code:'.$request->user()?->getAuthIdentifier()),
            Limit::perHour(6)->by('admin-code-h:'.$request->user()?->getAuthIdentifier()),
        ]);
        RateLimiter::for('admin-verify', fn (Request $request) => Limit::perMinutes(10, 5)
            ->by('admin-verify:'.$request->user()?->getAuthIdentifier()));

        // Limiteurs nommés : un compteur par usage. Un « throttle:20,1 » anonyme partage
        // sa clé (IP) avec les autres routes : les 21 appels du diagnostic bloquaient l'envoi du code.
        foreach (['diagnostic' => 60, 'otp' => 20, 'register' => 10, 'practice' => 30, 'answers' => 60, 'writing' => 6, 'examiner' => 40, 'admin' => 120, 'contact' => 5] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)
                ->by($name.':'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
        }
    }
}
