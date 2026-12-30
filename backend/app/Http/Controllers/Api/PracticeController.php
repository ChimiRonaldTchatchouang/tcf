<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PracticeQuestionResource;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Services\Practice\AnswerRecorder;
use App\Services\Practice\SessionBuilder;
use App\Services\Practice\Streak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PracticeController extends Controller
{
    /** GET /practice : par épreuve, questions faites, réussite récente, erreurs à revoir. */
    public function overview(Request $request, SessionBuilder $builder, Streak $streak): JsonResponse
    {
        $user = $request->user();
        $skills = collect(SessionBuilder::SKILLS)->map(function ($skill) use ($user, $builder) {
            $recent = $user->answers()->whereHas('question', fn ($q) => $q->where('skill_code', $skill))
                ->latest('answered_at')->limit(50)->pluck('is_correct');

            return [
                'skill' => $skill,
                'answered' => $user->answers()->whereHas('question', fn ($q) => $q->where('skill_code', $skill))->count(),
                'accuracy' => $recent->isEmpty() ? null : (int) round(100 * $recent->filter()->count() / $recent->count()),
                'due' => $builder->dueReviews($user, $skill)->count(),
            ];
        })->values();

        return response()->json([
            'today_skill' => $builder->planSkill($user),
            'skills' => $skills,
            'reviews_due' => $skills->sum('due'),
            'streak_days' => $streak->days($user),
        ]);
    }

    /** POST /practice/sessions : compose une séance et renvoie toutes ses questions (jouable hors ligne). */
    public function start(Request $request, SessionBuilder $builder): JsonResponse
    {
        $data = $request->validate([
            'skill' => ['nullable', Rule::in(SessionBuilder::SKILLS)],
            'kind' => ['nullable', Rule::in(['plan', 'skill', 'review'])],
        ]);
        $kind = $data['kind'] ?? ($request->filled('skill') ? 'skill' : 'plan');
        $session = $builder->build($request->user(), $data['skill'] ?? null, $kind);
        abort_if($session->total === 0, 422, __('practice.empty'));

        $questions = Question::query()->with('choices')->whereIn('id', $session->question_ids)->get()->keyBy('id');

        return response()->json([
            'session' => $this->present($session),
            'questions' => collect($session->question_ids)
                ->map(fn ($id) => new PracticeQuestionResource($questions[$id]))->values(),
        ], 201);
    }

    /** POST /answers/batch : idempotent par client_uuid (renvoyable sans risque après une coupure). */
    public function batch(Request $request, AnswerRecorder $recorder): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:200'],
            'answers.*.client_uuid' => ['required', 'uuid'],
            'answers.*.item' => ['required', 'string', 'max:48'],
            'answers.*.choice' => ['nullable', 'in:A,B,C,D'],
            'answers.*.time_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'answers.*.answered_at' => ['nullable', 'date'],
            'answers.*.session' => ['nullable', 'uuid'],
        ]);

        return response()->json($recorder->record($request->user(), $data['answers']));
    }

    /** POST /practice/sessions/{uuid}/finish : clôt la séance (rejouable) et renvoie le bilan. */
    public function finish(Request $request, string $uuid): JsonResponse
    {
        $session = $this->find($request, $uuid);
        $answers = $session->answers()->get();
        $session->forceFill([
            'correct' => $answers->where('is_correct', true)->count(),
            'finished_at' => $session->finished_at ?? now(),
        ])->save();

        return response()->json(['session' => $this->present($session->fresh())]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        return response()->json(['session' => $this->present($this->find($request, $uuid))]);
    }

    private function find(Request $request, string $uuid): PracticeSession
    {
        return PracticeSession::query()->where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function present(PracticeSession $session): array
    {
        $answers = $session->answers()->with('question:id,ref,cefr_level')->get();

        return [
            'uuid' => $session->uuid,
            'skill' => $session->skill_code,
            'kind' => $session->kind,
            'total' => $session->total,
            'answered' => $answers->count(),
            'correct' => $answers->where('is_correct', true)->count(),
            'by_level' => $answers->groupBy(fn ($a) => $a->question->cefr_level)
                ->map(fn ($g) => ['total' => $g->count(), 'correct' => $g->where('is_correct', true)->count()]),
            'errors' => $answers->where('is_correct', false)->map(fn ($a) => $a->question->ref)->values(),
            'finished_at' => $session->finished_at?->toIso8601String(),
        ];
    }
}
