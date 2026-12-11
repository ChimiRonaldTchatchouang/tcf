<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudyPlanController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $plan = $request->user()->activePlan;
        abort_unless($plan, 404);

        return response()->json([
            'exam_date' => $plan->exam_date->toDateString(),
            'target_nclc' => $plan->target_nclc,
            'weeks' => $plan->weeks,
            'realistic' => $plan->realistic,
            'suggested_target' => $plan->suggested_target,
            'schedule' => $plan->schedule_json,
            'generated_at' => $plan->generated_at->toIso8601String(),
        ]);
    }

    public function regenerate(Request $request, AccountService $accounts): JsonResponse
    {
        abort_unless($accounts->regeneratePlan($request->user()), 422, __('plan.no_exam_date'));

        $request->user()->unsetRelation('activePlan');

        return $this->show($request);
    }
}
