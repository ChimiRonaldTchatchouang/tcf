<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Practice\SessionBuilder;
use App\Services\Practice\Streak;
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

        $week = $plan?->weekOn($today->toDateString());
        $nextMock = $plan?->nextMockFrom($today->toDateString());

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
                'available' => true,
                'skill' => app(SessionBuilder::class)->planSkill($user),
                'done' => $user->practiceSessions()->whereNotNull('finished_at')
                    ->where('finished_at', '>=', now($user->timezone ?: 'Africa/Douala')->startOfDay()->utc())->exists(),
            ],
            'skills' => collect(['co', 'ce', 'ee'])->mapWithKeys(fn ($s) => [$s => isset($estimates[$s]) ? [
                'nclc' => $estimates[$s]->nclc,
                'score_low' => $estimates[$s]->score_low,
                'score_high' => $estimates[$s]->score_high,
                'source' => $estimates[$s]->source,
            ] : null]),
            'ee_pending' => $ee && in_array($ee->status, ['pending', 'queued', 'grading'], true),
            'streak_days' => app(Streak::class)->days($user),
            'reviews_due' => collect(SessionBuilder::SKILLS)->sum(fn ($s) => app(SessionBuilder::class)->dueReviews($user, $s)->count()),
            'next_mock_exam' => $nextMock,
            'plan' => $plan ? ['weeks' => $plan->weeks, 'realistic' => $plan->realistic, 'suggested_target' => $plan->suggested_target] : null,
            // Accès complet (offre unique, activé par l'admin en attendant le paiement automatique).
            'pass' => $user->accessState(),
        ]);
    }
}
