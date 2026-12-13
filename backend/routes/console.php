<?php

use App\Models\OtpCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Lancé chaque minute par le cron o2switch (`artisan schedule:run`) : pas de worker permanent.
// Une correction EE peut durer 2 à 3 minutes : retry_after (240 s) et le $timeout du job sont dimensionnés pour.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5)->runInBackground();
Schedule::command('cap7:emails')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('model:prune', ['--model' => [OtpCode::class]])->daily();

// Battement du cron : l'admin voit à quelle heure la planification est passée pour la dernière fois.
Schedule::call(fn () => Cache::forever('cap7:heartbeat', now()->toIso8601String()))->everyMinute()->name('cap7:heartbeat');
