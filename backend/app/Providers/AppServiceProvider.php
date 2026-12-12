<?php

namespace App\Providers;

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
            : new ClaudeWritingGrader);
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$request->ip()),
            Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email'))),
        ]);

        // Limiteurs nommés : un compteur par usage. Un « throttle:20,1 » anonyme partage
        // sa clé (IP) avec les autres routes : les 21 appels du diagnostic bloquaient l'envoi du code.
        foreach (['diagnostic' => 60, 'otp' => 20, 'register' => 10, 'practice' => 30, 'answers' => 60, 'writing' => 6] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)
                ->by($name.':'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
        }
    }
}
