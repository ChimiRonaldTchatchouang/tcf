<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EoSubmissionResource;
use App\Http\Resources\EoTaskResource;
use App\Models\EoSubmission;
use App\Models\EoTask;
use App\Models\ExamAttempt;
use App\Services\Speaking\Examiner;
use App\Services\Speaking\SpeakingService;
use App\Services\Writing\GradingFailed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Entraînement à l'expression orale. La voix est transcrite dans le navigateur ; le serveur reçoit
 * le texte des répliques, fait répondre l'examinateur (tâche 2) et corrige en file d'attente.
 */
class SpeakingController extends Controller
{
    /** GET /eo/tasks */
    public function index(Request $request, SpeakingService $speaking): JsonResponse
    {
        $user = $request->user();
        $mine = $user->eoSubmissions()->whereNull('exam_attempt_id')->latest('id')->get();
        $tasks = $this->practiceTasks()->get()->groupBy('task_no');

        return response()->json([
            'groups' => collect([1, 2, 3])->map(fn ($no) => [
                'task_no' => $no,
                'tasks' => ($tasks[$no] ?? collect())->map(function (EoTask $t) use ($mine) {
                    $last = $mine->firstWhere('eo_task_id', $t->id);

                    return [
                        'ref' => $t->ref,
                        'name' => $t->name_fr,
                        'prompt' => $t->prompt_fr,
                        'speak_seconds' => $t->speak_seconds,
                        'last' => $last ? ['uuid' => $last->uuid, 'status' => $last->status, 'score_20' => $last->status === 'done' ? $last->score_20 : null] : null,
                    ];
                })->values(),
            ]),
            'remaining_today' => $speaking->remainingToday($user),
            'daily_limit' => (int) config('cap7.ai.daily_limit_eo'),
        ]);
    }

    /** GET /eo/tasks/{ref} */
    public function task(string $ref): JsonResponse
    {
        return response()->json(['task' => new EoTaskResource($this->practiceTasks()->where('ref', $ref)->firstOrFail())]);
    }

    /** POST /eo/turns : réplique de l'examinateur pendant l'interaction (tâche 2). */
    public function turn(Request $request, Examiner $examiner): JsonResponse
    {
        $data = $request->validate([
            'task' => ['required', 'string', 'max:48'],
            'turns' => ['required', 'array', 'min:1', 'max:'.(2 * (int) config('cap7.ai.examiner_max_turns'))],
            'turns.*.role' => ['required', 'in:examiner,candidate'],
            'turns.*.text' => ['present', 'nullable', 'string', 'max:3000'],
        ]);
        $task = EoTask::query()->where('ref', $data['task'])->where('kind', 'interaction')->first();
        if (! $task || ! $this->canUse($request, $task)) {
            abort(404);
        }

        $turns = array_map(fn ($t) => ['role' => $t['role'], 'text' => trim((string) $t['text'])], $data['turns']);
        try {
            $reply = $examiner->reply($task, $turns);
        } catch (GradingFailed) {
            // L'échange continue sans l'IA : relance neutre tirée des relances prévues.
            $followUps = $task->follow_ups_json ?: [];
            $reply = $followUps ? $followUps[array_rand($followUps)] : __('speaking.fallback_reply');
        }

        return response()->json(['reply' => $reply]);
    }

    /** POST /eo/submissions : dépôt idempotent de la transcription, correction en file d'attente. */
    public function submit(Request $request, SpeakingService $speaking): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'task' => ['required', 'string', 'max:48'],
            'turns' => ['present', 'array', 'max:80'],
            'turns.*.role' => ['required', 'in:examiner,candidate'],
            'turns.*.text' => ['present', 'nullable', 'string', 'max:5000'],
            'turns.*.seconds' => ['nullable', 'integer', 'min:0', 'max:900'],
            'speaking_seconds' => ['required', 'integer', 'min:0', 'max:900'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
        ]);
        $user = $request->user();

        $existing = EoSubmission::query()->where('uuid', $data['client_uuid'])->first();
        if ($existing) {
            abort_unless($existing->user_id === $user->id, 409);

            return response()->json(['submission' => new EoSubmissionResource($existing->load('task'))]);
        }
        $task = $this->practiceTasks()->where('ref', $data['task'])->first();
        if (! $task) {
            return response()->json(['message' => __('writing.unknown_task'), 'errors' => ['task' => [__('writing.unknown_task')]]], 422);
        }
        if ($speaking->remainingToday($user) <= 0) {
            return response()->json(['message' => __('writing.daily_limit'), 'reason' => 'daily_limit'], 429);
        }

        $submission = $speaking->submit($user, $task, $data['turns'], $data['speaking_seconds'], $data['confidence'] ?? null, 'practice', $data['client_uuid']);

        return response()->json(['submission' => new EoSubmissionResource($submission->fresh('task'))], 202);
    }

    /** GET /eo/submissions/{uuid} */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $submission = $request->user()->eoSubmissions()->with('task')->where('uuid', $uuid)->firstOrFail();

        return response()->json(['submission' => new EoSubmissionResource($submission)]);
    }

    /** Tâche d'entraînement, ou tâche d'un examen blanc que l'apprenant est en train de passer. */
    private function canUse(Request $request, EoTask $task): bool
    {
        if ($task->examSession && $task->examSession->number >= config('cap7.practice.first_session')) {
            return true;
        }

        return ExamAttempt::query()->where('user_id', $request->user()->id)
            ->where('exam_session_id', $task->exam_session_id)->whereNull('submitted_at')
            ->where('deadline_at', '>', now()->subMinutes(2))->exists();
    }

    private function practiceTasks()
    {
        return EoTask::query()
            ->whereHas('examSession', fn ($q) => $q->where('number', '>=', config('cap7.practice.first_session')))
            ->orderBy('exam_session_id')->orderBy('task_no');
    }
}
