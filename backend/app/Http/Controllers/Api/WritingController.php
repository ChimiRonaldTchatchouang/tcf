<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EeSubmissionResource;
use App\Http\Resources\EeTaskResource;
use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Services\Writing\WritingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Entraînement à l'expression écrite : tâches des sessions 11 à 20, dépôt d'un texte,
 * correction par IA en file d'attente, suivi par sondage.
 */
class WritingController extends Controller
{
    /** GET /ee/tasks : tâches d'entraînement par type (T1, T2, T3), dernières corrections, quota du jour. */
    public function index(Request $request, WritingService $writing): JsonResponse
    {
        $user = $request->user();
        $mine = $user->eeSubmissions()->whereNull('exam_attempt_id')->with('task')->latest('id')->get();
        $tasks = $this->practiceTasks()->get()->groupBy('task_no');

        return response()->json([
            'groups' => collect([1, 2, 3])->map(fn ($no) => [
                'task_no' => $no,
                'tasks' => ($tasks[$no] ?? collect())->map(function (EeTask $t) use ($mine) {
                    $last = $mine->firstWhere('ee_task_id', $t->id);

                    return [
                        'ref' => $t->ref,
                        'genre' => $t->genre,
                        'prompt' => $t->prompt_fr,
                        'min_words' => $t->min_words,
                        'max_words' => $t->max_words,
                        'last' => $last ? ['uuid' => $last->uuid, 'status' => $last->status, 'score_20' => $last->status === 'done' ? $last->score_20 : null] : null,
                    ];
                })->values(),
            ]),
            'recent' => EeSubmissionResource::collection($mine->take(5))->resolve($request),
            'remaining_today' => $writing->remainingToday($user),
            'daily_limit' => (int) config('cap7.ai.daily_limit'),
        ]);
    }

    /** GET /ee/tasks/{ref} */
    public function task(string $ref): JsonResponse
    {
        return response()->json(['task' => new EeTaskResource($this->practiceTasks()->where('ref', $ref)->firstOrFail())]);
    }

    /** POST /ee/submissions : dépôt idempotent (client_uuid), correction en file d'attente. */
    public function submit(Request $request, WritingService $writing): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'task' => ['required', 'string', 'max:48'],
            'text' => ['required', 'string', 'max:12000'],
        ]);
        $user = $request->user();

        $existing = EeSubmission::query()->where('uuid', $data['client_uuid'])->first();
        if ($existing) {
            abort_unless($existing->user_id === $user->id, 409);

            return response()->json(['submission' => new EeSubmissionResource($existing->load('task'))], 200);
        }

        $task = $this->practiceTasks()->where('ref', $data['task'])->first();
        if (! $task) {
            return response()->json(['message' => __('writing.unknown_task'), 'errors' => ['task' => [__('writing.unknown_task')]]], 422);
        }
        if ($writing->remainingToday($user) <= 0) {
            return response()->json(['message' => __('writing.daily_limit'), 'reason' => 'daily_limit'], 429);
        }

        $submission = $writing->submit($user, $task, $data['text'], 'practice', $data['client_uuid']);

        return response()->json(['submission' => new EeSubmissionResource($submission->fresh('task'))], 202);
    }

    /** GET /ee/submissions/{uuid} : état et, une fois corrigée, la correction complète. */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $submission = $request->user()->eeSubmissions()->with('task')->where('uuid', $uuid)->firstOrFail();

        return response()->json(['submission' => new EeSubmissionResource($submission)]);
    }

    private function practiceTasks()
    {
        return EeTask::query()->where('context', 'session')
            ->whereHas('examSession', fn ($q) => $q->where('number', '>=', config('cap7.practice.first_session')))
            ->orderBy('exam_session_id')->orderBy('task_no');
    }
}
