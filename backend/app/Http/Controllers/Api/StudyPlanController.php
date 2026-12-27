<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountService;
use App\Support\Calendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudyPlanController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $plan = $user->activePlan;
        abort_unless($plan, 404);
        $tz = $user->timezone ?: 'Africa/Douala';
        $google = collect(Calendar::events($user, $plan))->whereIn('key', ['daily', 'exam'])
            ->mapWithKeys(fn ($e) => [$e['key'] => Calendar::googleUrl($e, $tz)]);

        return response()->json([
            'exam_date' => $plan->exam_date->toDateString(),
            'target_nclc' => $plan->target_nclc,
            'weeks' => $plan->weeks,
            'realistic' => $plan->realistic,
            'suggested_target' => $plan->suggested_target,
            'schedule' => $plan->schedule_json,
            'generated_at' => $plan->generated_at->toIso8601String(),
            'calendar' => ['google_daily' => $google['daily'] ?? null, 'google_exam' => $google['exam'] ?? null],
        ]);
    }

    /** GET /study-plan/calendar.ics : tout le programme pour Apple Calendar, Outlook ou un import Google. */
    public function calendar(Request $request): Response
    {
        $user = $request->user();
        $plan = $user->activePlan;
        abort_unless($plan, 404);

        return response(Calendar::ics($user, Calendar::events($user, $plan)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="programme-cap7.ics"',
        ]);
    }

    public function regenerate(Request $request, AccountService $accounts): JsonResponse
    {
        abort_unless($accounts->regeneratePlan($request->user()), 422, __('plan.no_exam_date'));

        $request->user()->unsetRelation('activePlan');

        return $this->show($request);
    }
}
