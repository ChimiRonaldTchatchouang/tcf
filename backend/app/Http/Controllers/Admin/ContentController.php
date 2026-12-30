<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiagnosticQuestionResource;
use App\Models\EeTask;
use App\Models\EoTask;
use App\Models\ExamSession;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Contenu en lecture seule : il s'écrit dans content/ et s'importe par `content:import` (règle du projet).
 * L'admin voit les sessions, les questions comme le candidat (avec la réponse) et leurs statistiques.
 */
class ContentController extends Controller
{
    public function sessions(Request $request): JsonResponse
    {
        $data = $request->validate(['skill' => ['nullable', 'in:co,ce,ee,eo']]);
        $sessions = ExamSession::query()
            ->when($data['skill'] ?? null, fn ($q, $s) => $q->where('skill_code', $s))
            ->orderBy('skill_code')->orderBy('number')->get();

        $questions = DB::table('questions')->whereNotNull('exam_session_id')
            ->selectRaw('exam_session_id, COUNT(*) as n')->groupBy('exam_session_id')->pluck('n', 'exam_session_id');
        $answers = DB::table('answers')->join('questions', 'questions.id', '=', 'answers.question_id')
            ->whereNotNull('questions.exam_session_id')
            ->selectRaw('questions.exam_session_id as sid, COUNT(*) as n, SUM(CASE WHEN answers.is_correct THEN 1 ELSE 0 END) as ok')
            ->groupBy('questions.exam_session_id')->get()->keyBy('sid');
        $ee = DB::table('ee_tasks')->whereNotNull('exam_session_id')->selectRaw('exam_session_id, COUNT(*) as n')->groupBy('exam_session_id')->pluck('n', 'exam_session_id');
        $eo = DB::table('eo_tasks')->whereNotNull('exam_session_id')->selectRaw('exam_session_id, COUNT(*) as n')->groupBy('exam_session_id')->pluck('n', 'exam_session_id');
        $attempts = DB::table('exam_attempts')->whereNotNull('submitted_at')
            ->selectRaw('exam_session_id, COUNT(*) as n, AVG(score) as avg')->groupBy('exam_session_id')->get()->keyBy('exam_session_id');
        $flagged = $this->flagged()->countBy('session');

        return response()->json([
            'data' => $sessions->map(fn (ExamSession $s) => [
                'id' => $s->id,
                'skill' => $s->skill_code,
                'number' => $s->number,
                'title' => $s->title,
                'status' => $s->status,
                'content_version' => $s->content_version,
                'use' => in_array($s->number, config('cap7.plan.mock_sessions'), true) ? 'exam' : 'practice',
                'items' => (int) ($questions[$s->id] ?? $ee[$s->id] ?? $eo[$s->id] ?? 0),
                'answers' => (int) ($answers[$s->id]->n ?? 0),
                'success_rate' => isset($answers[$s->id]) && $answers[$s->id]->n ? round($answers[$s->id]->ok / $answers[$s->id]->n, 3) : null,
                'attempts' => (int) ($attempts[$s->id]->n ?? 0),
                'avg_score' => isset($attempts[$s->id]) && $attempts[$s->id]->avg !== null ? round((float) $attempts[$s->id]->avg, 1) : null,
                'flagged' => (int) ($flagged[$s->id] ?? 0),
                'imported_at' => $s->updated_at?->toIso8601String(),
            ])->values(),
            'last_import' => ExamSession::query()->max('updated_at'),
        ]);
    }

    public function show(ExamSession $session): JsonResponse
    {
        $base = [
            'id' => $session->id, 'skill' => $session->skill_code, 'number' => $session->number, 'title' => $session->title,
            'status' => $session->status, 'content_version' => $session->content_version, 'duration_seconds' => $session->duration_seconds,
        ];

        if ($session->skill_code === 'ee') {
            $stats = DB::table('ee_submissions')->where('status', 'done')
                ->selectRaw('ee_task_id, COUNT(*) as n, AVG(score_20) as avg')->groupBy('ee_task_id')->get()->keyBy('ee_task_id');

            return response()->json(['session' => $base, 'tasks' => EeTask::query()->where('exam_session_id', $session->id)->orderBy('task_no')->get()
                ->map(fn (EeTask $t) => [
                    'ref' => $t->ref, 'task_no' => $t->task_no, 'genre' => $t->genre, 'prompt' => $t->prompt_fr,
                    'documents' => $t->documents_json, 'min_words' => $t->min_words, 'max_words' => $t->max_words,
                    'model_answer' => $t->model_answer_fr,
                    'submissions' => (int) ($stats[$t->id]->n ?? 0),
                    'avg_score_20' => isset($stats[$t->id]) ? round((float) $stats[$t->id]->avg, 1) : null,
                ])->values(), 'questions' => []]);
        }
        if ($session->skill_code === 'eo') {
            $stats = DB::table('eo_submissions')->where('status', 'done')
                ->selectRaw('eo_task_id, COUNT(*) as n, AVG(score_20) as avg')->groupBy('eo_task_id')->get()->keyBy('eo_task_id');

            return response()->json(['session' => $base, 'tasks' => EoTask::query()->where('exam_session_id', $session->id)->orderBy('task_no')->get()
                ->map(fn (EoTask $t) => [
                    'ref' => $t->ref, 'task_no' => $t->task_no, 'genre' => $t->name_fr, 'prompt' => $t->prompt_fr,
                    'documents' => null, 'min_words' => null, 'max_words' => null, 'model_answer' => $t->role_card_fr,
                    'prep_seconds' => $t->prep_seconds, 'speak_seconds' => $t->speak_seconds,
                    'submissions' => (int) ($stats[$t->id]->n ?? 0),
                    'avg_score_20' => isset($stats[$t->id]) ? round((float) $stats[$t->id]->avg, 1) : null,
                ])->values(), 'questions' => []]);
        }

        $questions = $session->questions()->with('choices')->get();
        $stats = $this->questionStats($questions->pluck('id')->all());

        return response()->json(['session' => $base, 'tasks' => [], 'questions' => $questions->map(function (Question $q) use ($stats) {
            $doc = $q->document_json;
            $audio = $q->audio_json;
            $s = $stats[$q->id] ?? null;

            return [
                'ref' => $q->ref,
                'position' => $q->position,
                'level' => $q->cefr_level,
                'status' => $q->status,
                'stem' => $q->stem_fr,
                'document' => $doc ? [
                    'kind' => $doc['kind'] ?? null, 'title' => $doc['title'] ?? null, 'text' => $doc['text'] ?? null,
                    'image' => isset($doc['image']) ? [
                        'url' => DiagnosticQuestionResource::media($doc['image']['file'] ?? null),
                        'description' => $doc['image']['description'] ?? null,
                    ] : null,
                ] : null,
                'audio' => $audio ? [
                    'url' => DiagnosticQuestionResource::media($audio['file'] ?? null),
                    'seconds' => $audio['seconds'] ?? null,
                    'script' => collect($audio['script'] ?? [])->map(fn ($l) => ['voice' => $l['voix'] ?? 'N', 'text' => $l['texte'] ?? ''])->values(),
                    'missing' => ! DiagnosticQuestionResource::media($audio['file'] ?? null),
                ] : null,
                'choices' => $q->choices->map(fn ($c) => [
                    'label' => $c->label, 'text' => $c->text, 'correct' => (bool) $c->is_correct,
                    'picked' => (int) ($s['choices'][$c->label] ?? 0),
                ])->values(),
                'explanation' => $q->explanation_fr,
                'rule' => $q->rule_fr,
                'stats' => [
                    'answers' => $s['n'] ?? 0,
                    'success_rate' => $s['rate'] ?? null,
                    'avg_seconds' => $s['avg_seconds'] ?? null,
                    'flag' => $this->flag($q->cefr_level, $s),
                ],
            ];
        })->values()]);
    }

    /** GET /admin/content/calibration : questions dont la réussite ne colle pas avec leur niveau CECR. */
    public function calibration(): JsonResponse
    {
        return response()->json(['data' => $this->flagged(), 'min_answers' => (int) config('cap7.admin.calibration_min_answers')]);
    }

    private function flagged(): Collection
    {
        $questions = Question::query()->whereNotNull('exam_session_id')->get(['id', 'ref', 'exam_session_id', 'cefr_level', 'skill_code', 'stem_fr']);
        $stats = $this->questionStats($questions->pluck('id')->all());
        $flagged = $questions->map(function (Question $q) use ($stats) {
            $s = $stats[$q->id] ?? null;
            $flag = $this->flag($q->cefr_level, $s);

            return $flag ? [
                'ref' => $q->ref, 'session' => $q->exam_session_id, 'skill' => $q->skill_code, 'level' => $q->cefr_level,
                'stem' => mb_strimwidth((string) $q->stem_fr, 0, 140, '…'),
                'answers' => $s['n'], 'success_rate' => $s['rate'], 'expected' => config('cap7.admin.expected_success')[$q->cefr_level] ?? null,
                'flag' => $flag,
            ] : null;
        })->filter()->values();

        return $flagged;
    }

    /** @return array<int, array{n: int, rate: float, avg_seconds: ?float, choices: array<string, int>}> */
    private function questionStats(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = DB::table('answers')->whereIn('question_id', $ids)
            ->selectRaw('question_id, choice, COUNT(*) as n, SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as ok, SUM(time_ms) as t, COUNT(time_ms) as tn')
            ->groupBy('question_id', 'choice')->get()->groupBy('question_id');

        $out = [];
        foreach ($rows as $qid => $group) {
            $n = (int) $group->sum('n');
            $tn = (int) $group->sum('tn');
            $out[$qid] = [
                'n' => $n,
                'rate' => $n ? round($group->sum('ok') / $n, 3) : 0.0,
                'avg_seconds' => $tn ? round($group->sum('t') / $tn / 1000, 1) : null,
                'choices' => $group->filter(fn ($r) => $r->choice !== null)->mapWithKeys(fn ($r) => [$r->choice => (int) $r->n])->all(),
            ];
        }

        return $out;
    }

    /** too_easy | too_hard | null, seulement au-delà du nombre minimal de réponses. */
    private function flag(string $level, ?array $stats): ?string
    {
        $range = config('cap7.admin.expected_success')[$level] ?? null;
        if (! $range || ! $stats || $stats['n'] < (int) config('cap7.admin.calibration_min_answers')) {
            return null;
        }

        return $stats['rate'] > $range[1] ? 'too_easy' : ($stats['rate'] < $range[0] ? 'too_hard' : null);
    }
}
