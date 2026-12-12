<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiagnosticQuestionResource;
use App\Mail\ScoreMail;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Question;
use App\Services\Account\AccountService;
use App\Services\Exam\ExamGrader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Examens blancs en conditions authentiques : 39 questions, chrono officiel tenu par le serveur,
 * aucune réponse envoyée avant la fin, correction complète après remise.
 */
class ExamController extends Controller
{
    /** Épreuves passées en examen blanc (EE et EO : jalons J5 et J7). */
    public const SKILLS = ['co', 'ce'];

    /** GET /exams : sessions réservées aux examens blancs, avec le meilleur résultat et le prochain prévu. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $attempts = ExamAttempt::query()->where('user_id', $user->id)->orderByDesc('started_at')->get();
        $planned = collect($user->activePlan?->mockExams() ?? [])
            ->filter(fn ($m) => $m['due_on'] >= $user->localToday() && in_array($m['skill'], self::SKILLS, true));

        $sessions = ExamSession::query()
            ->whereIn('skill_code', self::SKILLS)
            ->where('number', '<=', config('cap7.plan.sessions_per_skill'))
            ->orderBy('skill_code')->orderBy('number')
            ->get()
            ->map(function (ExamSession $s) use ($attempts, $planned) {
                $mine = $attempts->where('exam_session_id', $s->id);
                $done = $mine->whereNotNull('submitted_at');
                $current = $mine->first(fn ($a) => $a->inProgress());

                return [
                    'id' => $s->id,
                    'skill' => $s->skill_code,
                    'number' => $s->number,
                    'duration_seconds' => $s->duration_seconds,
                    'best' => $done->isEmpty() ? null : [
                        'score' => $done->max('score'),
                        'nclc' => $done->sortByDesc('score')->first()->nclc,
                        'uuid' => $done->sortByDesc('score')->first()->uuid,
                    ],
                    'in_progress' => $current?->uuid,
                    'planned_on' => $planned->first(fn ($m) => $m['skill'] === $s->skill_code && $m['session'] === $s->number)['due_on'] ?? null,
                ];
            });

        return response()->json([
            'sessions' => $sessions,
            'next' => $planned->sortBy('due_on')->first(),
        ]);
    }

    /** POST /exams/{session}/start : commence (ou reprend, si le chrono tourne encore) une tentative. */
    public function start(Request $request, string $session): JsonResponse
    {
        $user = $request->user();
        $exam = ExamSession::query()->whereIn('skill_code', self::SKILLS)
            ->where('number', '<=', config('cap7.plan.sessions_per_skill'))->findOrFail($session);

        $attempt = ExamAttempt::query()->where('user_id', $user->id)->where('exam_session_id', $exam->id)
            ->whereNull('submitted_at')->where('deadline_at', '>', now())->first()
            ?? ExamAttempt::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
                'exam_session_id' => $exam->id,
                'skill_code' => $exam->skill_code,
                'started_at' => now(),
                'deadline_at' => now()->addSeconds($exam->duration_seconds),
            ]);

        $questions = Question::query()->with('choices')->where('exam_session_id', $exam->id)->orderBy('position')->get();

        return response()->json([
            'attempt' => [
                'uuid' => $attempt->uuid,
                'skill' => $exam->skill_code,
                'number' => $exam->number,
                'duration_seconds' => $exam->duration_seconds,
                'deadline_at' => $attempt->deadline_at->toIso8601String(),
                'server_now' => now()->toIso8601String(),
            ],
            // Sans réponse ni explication : elles ne sont envoyées qu'après la remise.
            'questions' => DiagnosticQuestionResource::collection($questions),
        ], 201);
    }

    /** POST /exams/attempts/{uuid}/submit : remise (une seule fois), note, NCLC estimé, e-mail. */
    public function submit(Request $request, string $uuid, ExamGrader $grader, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['present', 'array', 'max:39'],
            'answers.*.item' => ['required', 'string', 'max:48'],
            'answers.*.choice' => ['nullable', 'in:A,B,C,D'],
        ]);
        $user = $request->user();
        $attempt = $this->find($request, $uuid);
        if ($attempt->submitted_at === null) {
            $grader->grade($user, $attempt, $data['answers']);
            $accounts->regeneratePlan($user);
            Mail::to($user->email)->locale($user->locale)->queue(new ScoreMail($user, $attempt->fresh()));
        }

        return $this->show($request, $uuid);
    }

    /** GET /exams/attempts/{uuid} : résultat et correction détaillée (après remise seulement). */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $attempt = $this->find($request, $uuid);
        abort_if($attempt->submitted_at === null, 409, __('exam.not_submitted'));
        $en = app()->getLocale() === 'en';
        $given = $attempt->answers()->get()->keyBy('question_id');
        $questions = Question::query()->with('choices')->where('exam_session_id', $attempt->exam_session_id)->orderBy('position')->get();

        return response()->json([
            'attempt' => [
                'uuid' => $attempt->uuid,
                'skill' => $attempt->skill_code,
                'number' => $attempt->examSession->number,
                'score' => $attempt->score,
                'nclc' => $attempt->nclc,
                'correct' => $attempt->correct,
                'total' => $questions->count(),
                'by_level' => $attempt->by_level_json,
                'late' => $attempt->late,
                'submitted_at' => $attempt->submitted_at->toIso8601String(),
                'target_nclc' => $request->user()->target_nclc,
            ],
            'review' => $questions->map(fn (Question $q) => [
                'item' => $q->ref,
                'position' => $q->position,
                'level' => $q->cefr_level,
                'stem' => $q->stem_fr,
                'choice' => $given->get($q->id)?->choice,
                'answer' => $q->correctLabel(),
                'choices' => $q->choices->map(fn ($c) => ['label' => $c->label, 'text' => $c->text])->values(),
                'transcript' => collect($q->audio_json['script'] ?? [])->pluck('texte')->implode("\n") ?: null,
                'explanation' => ($en ? $q->explanation_en : null) ?? $q->explanation_fr,
            ]),
        ]);
    }

    private function find(Request $request, string $uuid): ExamAttempt
    {
        return ExamAttempt::query()->where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
    }
}
