<?php

namespace App\Services\Practice;

use App\Models\User;
use Carbon\CarbonImmutable;

/** Série : jours consécutifs avec au moins une réponse, jusqu'à aujourd'hui (ou hier si rien encore aujourd'hui). */
class Streak
{
    public function days(User $user): int
    {
        $tz = $user->timezone ?: 'Africa/Douala';
        $dates = $user->answers()->where('answered_at', '>=', now()->subDays(400))
            ->pluck('answered_at')
            ->map(fn ($at) => CarbonImmutable::parse($at)->setTimezone($tz)->toDateString())
            ->unique()->flip();

        $day = CarbonImmutable::now($tz)->startOfDay();
        if (! $dates->has($day->toDateString())) {
            $day = $day->subDay();
        }
        $streak = 0;
        while ($dates->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }
}
