<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /home : tout l'accueil en un appel. */
class HomeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $plan = $user->activePlan;
        $today = CarbonImmutable::today();
        $estimates = $user->latestEstimates();

        $week = null;
        $nextMock = null;
        if ($plan) {
            foreach ($plan->schedule_json as $w) {
                if ($w['starts_on'] <= $today->toDateString()) {
                    $week = $w;
                }
                foreach ($w['mock_exams'] as $m) {
                    if ($m['due_on'] >= $today->toDateString() && (! $nextMock || $m['due_on'] < $nextMock['due_on'])) {
                        $nextMock = $m;
                    }
                }
            }
            $week ??= $plan->schedule_json[0] ?? null;
        }

        $ee = $user->eeSubmissions()->latest('id')->first();

        return response()->json([
            'first_name' => $user->first_name,
            'target_nclc' => $user->target_nclc,
            'exam_date' => $user->exam_date?->toDateString(),
            'days_left' => $user->exam_date ? max(0, (int) $today->diffInDays($user->exam_date, false)) : null,
            'today' => [
                'focus' => $week['focus'] ?? [],
                'minutes' => $user->minutes_per_day,
                'phase' => $week['phase'] ?? null,
                'week' => $week['week'] ?? null,
                // Les séances d'entraînement arrivent au jalon J3.
                'available' => false,
            ],
            'skills' => collect(['co', 'ce', 'ee'])->mapWithKeys(fn ($s) => [$s => isset($estimates[$s]) ? [
                'nclc' => $estimates[$s]->nclc,
                'score_low' => $estimates[$s]->score_low,
                'score_high' => $estimates[$s]->score_high,
                'source' => $estimates[$s]->source,
            ] : null]),
            'ee_pending' => $ee && $ee->status === 'pending',
            'streak_days' => 0,
            'next_mock_exam' => $nextMock,
            'plan' => $plan ? ['weeks' => $plan->weeks, 'realistic' => $plan->realistic, 'suggested_target' => $plan->suggested_target] : null,
            // Paiement et passes : jalon J6.
            'pass' => ['status' => 'trial'],
        ]);
    }
}
