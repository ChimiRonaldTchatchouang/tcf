<?php

use App\Models\OtpCode;
use Illuminate\Support\Facades\Schedule;

// Lancé chaque minute par le cron o2switch (`artisan schedule:run`) : pas de worker permanent.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5)->runInBackground();
Schedule::command('cap7:emails')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('model:prune', ['--model' => [OtpCode::class]])->daily();
