<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiagnosticQuestionResource;
use App\Http\Resources\EeSubmissionResource;
use App\Http\Resources\EeTaskResource;
use App\Http\Resources\EoSubmissionResource;
use App\Http\Resources\EoTaskResource;
use App\Mail\ScoreMail;
use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Models\EoSubmission;
use App\Models\EoTask;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Question;
use App\Services\Account\AccountService;
use App\Services\Exam\ExamGrader;
use App\Services\Speaking\SpeakingService;
use App\Services\Writing\WritingService;
use App\Support\Contact;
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
    /** Épreuves passées en examen blanc. */
    public const SKILLS = ['co', 'ce', 'ee', 'eo'];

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
            // Examens visibles mais verrouillés (cadenas) tant que l'accès complet n'est pas activé.
            'access' => [
                ...$user->accessState(),
                'locked' => ! $user->hasFullAccess(),
                'price_xaf' => (int) config('cap7.offer.price_xaf'),
                'days' => (int) config('cap7.offer.days'),
                'orange_money' => Contact::orangeMoney(),
                'whatsapp_url' => Contact::whatsappUrl(__('exam.unlock_whatsapp', ['email' => $user->email])),
                'contact_url' => url('/contact'),
            ],
        ]);
    }

    /** POST /exams/{session}/start : commence (ou reprend, si le chrono tourne encore) une tentative. */
    public function start(Request $request, string $session): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasFullAccess(), 402, __('exam.locked'));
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
                'deadline_at' => now()->addSeconds($this->allowedSeconds($exam)),
            ]);

        $payload = match ($exam->skill_code) {
            'ee' => ['tasks' => EeTaskResource::collection(EeTask::query()->where('exam_session_id', $exam->id)->orderBy('task_no')->get())],
            'eo' => ['tasks' => EoTaskResource::collection(EoTask::query()->where('exam_session_id', $exam->id)->orderBy('task_no')->get())],
            // Sans réponse ni explication : elles ne sont envoyées qu'après la remise.
            default => ['questions' => DiagnosticQuestionResource::collection(
                Question::query()->with('choices')->where('exam_session_id', $exam->id)->orderBy('position')->get()
            )],
        };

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
    public function submit(Request $request, string $uuid, ExamGrader $grader, AccountService $accounts, WritingService $writing, SpeakingService $speaking): JsonResponse
    {
        $attempt = $this->find($request, $uuid);
        if ($attempt->skill_code === 'ee') {
            return $this->submitWriting($request, $attempt, $writing);
        }
        if ($attempt->skill_code === 'eo') {
            return $this->submitSpeaking($request, $attempt, $speaking);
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

    /** Remise de l'examen blanc d'EO : transcription des 3 tâches, corrigées en file d'attente. */
    private function submitSpeaking(Request $request, ExamAttempt $attempt, SpeakingService $speaking): JsonResponse
    {
        $data = $request->validate([
            'recordings' => ['present', 'array', 'max:3'],
            'recordings.*.task' => ['required', 'string', 'max:48'],
            'recordings.*.turns' => ['present', 'array', 'max:80'],
            'recordings.*.turns.*.role' => ['required', 'in:examiner,candidate'],
            'recordings.*.turns.*.text' => ['present', 'nullable', 'string', 'max:5000'],
            'recordings.*.speaking_seconds' => ['required', 'integer', 'min:0', 'max:900'],
            'recordings.*.confidence' => ['nullable', 'numeric', 'between:0,1'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($attempt, $data, $user, $speaking) {
            $locked = ExamAttempt::query()->lockForUpdate()->find($attempt->id);
            if ($locked->submitted_at !== null) {
                return;
            }
            $given = collect($data['recordings'])->keyBy('task');
            $now = now();
            $locked->update(['submitted_at' => $now, 'late' => $now->greaterThan($locked->deadline_at->copy()->addMinutes(2))]);
            foreach (EoTask::query()->where('exam_session_id', $locked->exam_session_id)->orderBy('task_no')->get() as $task) {
                $r = $given->get($task->ref);
                $speaking->submit($user, $task, $r['turns'] ?? [], (int) ($r['speaking_seconds'] ?? 0), $r['confidence'] ?? null, 'exam', attempt: $locked);
            }
        });

        return $this->show($request, $attempt->uuid);
    }

    /** GET /exams/attempts/{uuid} : résultat et correction détaillée (après remise seulement). */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $attempt = $this->find($request, $uuid);
        abort_if($attempt->submitted_at === null, 409, __('exam.not_submitted'));
        if (in_array($attempt->skill_code, ['ee', 'eo'], true)) {
            return $this->showProduction($request, $attempt);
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

    /** Résultat d'un examen d'écrit ou d'oral : note quand les 3 tâches sont corrigées. */
    private function showProduction(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $eo = $attempt->skill_code === 'eo';
        $subs = ($eo ? EoSubmission::query() : EeSubmission::query())
            ->with('task')->where('exam_attempt_id', $attempt->id)->get()->sortBy('task.task_no')->values();
        $final = $subs->every(fn ($s) => $s->isFinal());

        return response()->json([
            'attempt' => [
                'uuid' => $attempt->uuid,
                'skill' => $attempt->skill_code,
                'number' => $attempt->examSession->number,
                // grading : corrections en cours ; done : note disponible ; failed : aucune tâche n'a pu être corrigée.
                'status' => $attempt->score !== null ? 'done' : ($final ? 'failed' : 'grading'),
                'score' => $attempt->score,
                'nclc' => $attempt->nclc,
                'late' => $attempt->late,
                'submitted_at' => $attempt->submitted_at->toIso8601String(),
                'target_nclc' => $request->user()->target_nclc,
            ],
            'submissions' => $eo ? EoSubmissionResource::collection($subs) : EeSubmissionResource::collection($subs),
        ]);
    }

    /** Oral : 12 min de parole, plus la préparation de la tâche 2 et les transitions entre tâches. */
    private function allowedSeconds(ExamSession $exam): int
    {
        if ($exam->skill_code !== 'eo') {
            return $exam->duration_seconds;
        }

        return $exam->duration_seconds + (int) EoTask::query()->where('exam_session_id', $exam->id)->sum('prep_seconds') + 180;
    }

    private function find(Request $request, string $uuid): ExamAttempt
    {
        return ExamAttempt::query()->where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
    }
}
