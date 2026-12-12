<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiagnosticQuestionResource;
use App\Http\Resources\EeSubmissionResource;
use App\Http\Resources\EeTaskResource;
use App\Mail\ScoreMail;
use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Question;
use App\Services\Account\AccountService;
use App\Services\Exam\ExamGrader;
use App\Services\Writing\WritingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Examens blancs en conditions authentiques (CO et CE : 39 questions ; EE : 3 tâches), chrono officiel tenu par le serveur,
 * aucune réponse envoyée avant la fin, correction complète après remise.
 */
class ExamController extends Controller
{
    /** Épreuves passées en examen blanc (EO : jalon J7). */
    public const SKILLS = ['co', 'ce', 'ee'];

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

        $payload = $exam->skill_code === 'ee'
            ? ['tasks' => EeTaskResource::collection(EeTask::query()->where('exam_session_id', $exam->id)->orderBy('task_no')->get())]
            // Sans réponse ni explication : elles ne sont envoyées qu'après la remise.
            : ['questions' => DiagnosticQuestionResource::collection(
                Question::query()->with('choices')->where('exam_session_id', $exam->id)->orderBy('position')->get()
            )];

        return response()->json([
            'attempt' => [
                'uuid' => $attempt->uuid,
                'skill' => $exam->skill_code,
                'number' => $exam->number,
                'duration_seconds' => $exam->duration_seconds,
                'deadline_at' => $attempt->deadline_at->toIso8601String(),
                'server_now' => now()->toIso8601String(),
            ],
            ...$payload,
        ], 201);
    }

    /** POST /exams/attempts/{uuid}/submit : remise (une seule fois), note, NCLC estimé, e-mail. */
    public function submit(Request $request, string $uuid, ExamGrader $grader, AccountService $accounts, WritingService $writing): JsonResponse
    {
        $attempt = $this->find($request, $uuid);
        if ($attempt->skill_code === 'ee') {
            return $this->submitWriting($request, $attempt, $writing);
        }
        $data = $request->validate([
            'answers' => ['present', 'array', 'max:39'],
            'answers.*.item' => ['required', 'string', 'max:48'],
            'answers.*.choice' => ['nullable', 'in:A,B,C,D'],
        ]);
        $user = $request->user();
        if ($attempt->submitted_at === null) {
            $grader->grade($user, $attempt, $data['answers']);
            $accounts->regeneratePlan($user);
            Mail::to($user->email)->locale($user->locale)->queue(new ScoreMail($user, $attempt->fresh()));
        }

        return $this->show($request, $uuid);
    }

    /** Remise de l'examen blanc d'EE : 3 textes, corrigés en file d'attente ; la note arrive par e-mail. */
    private function submitWriting(Request $request, ExamAttempt $attempt, WritingService $writing): JsonResponse
    {
        $data = $request->validate([
            'texts' => ['present', 'array', 'max:3'],
            'texts.*.task' => ['required', 'string', 'max:48'],
            'texts.*.text' => ['nullable', 'string', 'max:12000'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($attempt, $data, $user, $writing) {
            $locked = ExamAttempt::query()->lockForUpdate()->find($attempt->id);
            if ($locked->submitted_at !== null) {
                return;
            }
            $given = collect($data['texts'])->keyBy('task');
            $now = now();
            $locked->update([
                'submitted_at' => $now,
                // 2 minutes de marge pour le réseau, comme en CO et CE.
                'late' => $now->greaterThan($locked->deadline_at->copy()->addMinutes(2)),
            ]);
            foreach (EeTask::query()->where('exam_session_id', $locked->exam_session_id)->orderBy('task_no')->get() as $task) {
                $writing->submit($user, $task, (string) ($given->get($task->ref)['text'] ?? ''), 'exam', attempt: $locked);
            }
        });

        return $this->show($request, $attempt->uuid);
    }

    /** GET /exams/attempts/{uuid} : résultat et correction détaillée (après remise seulement). */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $attempt = $this->find($request, $uuid);
        abort_if($attempt->submitted_at === null, 409, __('exam.not_submitted'));
        if ($attempt->skill_code === 'ee') {
            return $this->showWriting($request, $attempt);
        }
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

    private function showWriting(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $subs = EeSubmission::query()->with('task')->where('exam_attempt_id', $attempt->id)->get()->sortBy('task.task_no')->values();
        $final = $subs->every(fn (EeSubmission $s) => $s->isFinal());

        return response()->json([
            'attempt' => [
                'uuid' => $attempt->uuid,
                'skill' => 'ee',
                'number' => $attempt->examSession->number,
                // grading : corrections en cours ; done : note disponible ; failed : aucune tâche n'a pu être corrigée.
                'status' => $attempt->score !== null ? 'done' : ($final ? 'failed' : 'grading'),
                'score' => $attempt->score,
                'nclc' => $attempt->nclc,
                'late' => $attempt->late,
                'submitted_at' => $attempt->submitted_at->toIso8601String(),
                'target_nclc' => $request->user()->target_nclc,
            ],
            'submissions' => EeSubmissionResource::collection($subs),
        ]);
    }

    private function find(Request $request, string $uuid): ExamAttempt
    {
        return ExamAttempt::query()->where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
    }
}
