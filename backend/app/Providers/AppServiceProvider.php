<?php

namespace App\Providers;

use App\Services\Otp\LogOtpSender;
use App\Services\Otp\OtpSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OtpSender::class, fn () => match (config('cap7.otp.driver')) {
            default => new LogOtpSender,
        });
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$request->ip()),
            Limit::perMinute(5)->by('login:'.(string) $request->input('phone')),
        ]);

        // Limiteurs nommés : un compteur par usage. Un « throttle:20,1 » anonyme partage
        // sa clé (IP) avec les autres routes : les 21 appels du diagnostic bloquaient l'envoi du code.
        foreach (['diagnostic' => 60, 'otp' => 20, 'register' => 10] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)->by($name.':'.$request->ip()));
        }
    }
}
