<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GradeEeSubmission;
use App\Jobs\GradeEoSubmission;
use App\Models\EeSubmission;
use App\Models\EoSubmission;
use App\Models\ExamAttempt;
use App\Services\Admin\Audit;
use App\Services\Admin\Stats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Correction IA de l'écrit et de l'oral : file, relance, état du fournisseur, coût estimé. */
class AiController extends Controller
{
    private const STATUSES = ['pending', 'queued', 'grading', 'done', 'failed'];

    public function overview(): JsonResponse
    {
        $queues = [];
        $reasons = [];
        foreach (['ee' => 'ee_submissions', 'eo' => 'eo_submissions'] as $kind => $table) {
            $counts = DB::table($table)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
            $queues[$kind] = collect(self::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
            foreach (DB::table($table)->where('status', 'failed')->selectRaw('error, COUNT(*) as n')->groupBy('error')->get() as $r) {
                $reasons[$r->error ?? 'unknown'] = ($reasons[$r->error ?? 'unknown'] ?? 0) + (int) $r->n;
            }
        }

        // Jetons par jour et par modèle (30 jours), puis coût estimé au prix public.
        $from = now()->subDays(29)->startOfDay();
        $rows = collect();
        foreach (['ee_submissions', 'eo_submissions'] as $table) {
            $rows = $rows->merge(DB::table($table)->whereNotNull('graded_at')->where('graded_at', '>=', $from)->whereNotNull('model')
                ->selectRaw('DATE(graded_at) as d, model, COUNT(*) as n, SUM(COALESCE(input_tokens, 0)) as i, SUM(COALESCE(output_tokens, 0)) as o')
                ->groupBy('d', 'model')->get());
        }
        $series = [];
        for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
            $d = $day->toDateString();
            $today = $rows->where('d', $d);
            $series[] = [
                'date' => $d,
                'copies' => (int) $today->sum('n'),
                'input_tokens' => (int) $today->sum('i'),
                'output_tokens' => (int) $today->sum('o'),
                'usd' => round($today->sum(fn ($r) => Stats::cost($r->model, (int) $r->i, (int) $r->o)), 4),
            ];
        }
        $monthStart = now()->startOfMonth()->toDateString();
        $month = collect($series)->filter(fn ($s) => $s['date'] >= $monthStart);
        $monthUsd = $month->sum('usd');
        $copies = $month->sum('copies');
        $last = collect([
            DB::table('ee_submissions')->where('status', 'done')->whereNotNull('model')->max('graded_at'),
            DB::table('eo_submissions')->where('status', 'done')->whereNotNull('model')->max('graded_at'),
        ])->filter()->max();

        return response()->json([
            'provider' => [
                'driver' => config('cap7.ai.driver'),
                // Seulement « configurée ou non » : la clé n'est jamais renvoyée, même en partie.
                'key_configured' => filled(config('cap7.ai.key')),
                'model' => config('cap7.ai.model'),
                'last_success_at' => $last,
                'daily_limit_ee' => (int) config('cap7.ai.daily_limit'),
                'daily_limit_eo' => (int) config('cap7.ai.daily_limit_eo'),
            ],
            'queues' => $queues,
            'failed_reasons' => $reasons,
            'cost' => [
                'month_usd' => round($monthUsd, 2),
                'month_xaf' => (int) round($monthUsd * (float) config('cap7.admin.usd_to_xaf')),
                'today_usd' => round((float) (end($series)['usd'] ?? 0), 2),
                'copies_month' => $copies,
                'avg_per_copy_usd' => $copies ? round($monthUsd / $copies, 4) : null,
                'usd_to_xaf' => (float) config('cap7.admin.usd_to_xaf'),
                'series' => $series,
            ],
            'transcription' => [
                'avg_confidence' => ($c = DB::table('eo_submissions')->whereNotNull('confidence')->avg('confidence')) === null ? null : round((float) $c, 2),
                'near_empty' => DB::table('eo_submissions')->where('word_count', '<', 20)->count(),
                'total' => DB::table('eo_submissions')->count(),
            ],
        ]);
    }

    public function submissions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:ee,eo'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUSES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $model = $data['kind'] === 'ee' ? EeSubmission::class : EoSubmission::class;
        $page = $model::query()->with(['user:id,email,first_name', 'task:id,ref'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate(25);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($s) => [
                'id' => $s->id, 'kind' => $data['kind'], 'context' => $s->context, 'status' => $s->status, 'error' => $s->error,
                'task' => $s->task?->ref, 'user' => $s->user ? ['id' => $s->user->id, 'email' => $s->user->email, 'first_name' => $s->user->first_name] : null,
                'score_20' => $s->score_20, 'nclc' => $s->nclc, 'word_count' => $s->word_count, 'model' => $s->model,
                'input_tokens' => $s->input_tokens, 'output_tokens' => $s->output_tokens,
                'usd' => $s->model ? round(Stats::cost($s->model, (int) $s->input_tokens, (int) $s->output_tokens), 4) : null,
                'created_at' => $s->created_at?->toIso8601String(), 'graded_at' => $s->graded_at?->toIso8601String(),
            ])->values(),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** POST /admin/ai/retry : relance les copies en échec choisies (ou toutes) une fois l'IA disponible. */
    public function retry(Request $request, Audit $audit): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:ee,eo'],
            'ids' => ['required_without:all_failed', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'all_failed' => ['nullable', 'boolean'],
        ]);
        if (config('cap7.ai.driver') === 'claude' && blank(config('cap7.ai.key'))) {
            return response()->json(['message' => __('admin.ai_key_missing'), 'reason' => 'ai_key_missing'], 409);
        }

        [$model, $job] = $data['kind'] === 'ee' ? [EeSubmission::class, GradeEeSubmission::class] : [EoSubmission::class, GradeEoSubmission::class];
        $subs = $model::query()->where('status', 'failed')
            ->when(empty($data['all_failed']), fn ($q) => $q->whereIn('id', $data['ids'] ?? []))
            ->limit(500)->get();

        DB::transaction(function () use ($subs, $job) {
            foreach ($subs as $s) {
                $s->update(['status' => 'queued', 'error' => null, 'graded_at' => null]);
                if ($s->exam_attempt_id) {
                    // La note de l'examen blanc sera recalculée quand toutes les tâches seront de nouveau finales.
                    ExamAttempt::query()->whereKey($s->exam_attempt_id)->update(['score' => null, 'nclc' => null, 'correct' => null]);
                }
                $job::dispatch($s->id)->afterCommit();
            }
        });
        $audit->log('ai.retried', $data['kind'].'_submission', null, null, ['count' => $subs->count(), 'ids' => $subs->pluck('id')->take(50)->all()]);

        return response()->json(['retried' => $subs->count()]);
    }
}
