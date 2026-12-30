<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Stats;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** GET /admin/overview : chiffres clés, courbes sur 30 jours, NCLC, progression et alertes. */
class OverviewController extends Controller
{
    private const SKILLS = ['co', 'ce', 'ee', 'eo'];

    public function __invoke(): JsonResponse
    {
        $learners = fn ($q) => $q->where('role', 'learner');

        return response()->json([
            'kpis' => [
                'users' => ['total' => DB::table('users')->where('role', 'learner')->count(), ...Stats::windows('users', 'created_at', $learners)],
                'active' => [
                    'today' => DB::table('users')->where('role', 'learner')->where('last_active_at', '>=', now()->startOfDay())->count(),
                    'week' => DB::table('users')->where('role', 'learner')->where('last_active_at', '>=', now()->subDays(7))->count(),
                    'month' => DB::table('users')->where('role', 'learner')->where('last_active_at', '>=', now()->subDays(30))->count(),
                ],
                'practice' => Stats::windows('practice_sessions', 'finished_at'),
                'exams' => Stats::windows('exam_attempts', 'submitted_at'),
                'ee' => Stats::windows('ee_submissions', 'created_at'),
                'eo' => Stats::windows('eo_submissions', 'created_at'),
            ],
            'series' => $this->series(),
            'skills' => $this->skills(),
            'progression' => $this->progression(),
            'alerts' => $this->alerts(),
        ]);
    }

    /** Inscriptions et candidats actifs par jour (30 jours). Actif = au moins une réponse, séance, examen ou copie. */
    private function series(): array
    {
        $from = now()->subDays(29)->startOfDay();
        $signups = DB::table('users')->where('role', 'learner')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        $pairs = collect();
        foreach ([['answers', 'answered_at'], ['practice_sessions', 'started_at'], ['exam_attempts', 'started_at'], ['ee_submissions', 'created_at'], ['eo_submissions', 'created_at']] as [$table, $col]) {
            $pairs = $pairs->merge(DB::table($table)->where($col, '>=', $from)
                ->selectRaw("DATE({$col}) as d, user_id")->distinct()->get()
                ->map(fn ($r) => $r->d.'|'.$r->user_id));
        }
        $active = $pairs->unique()->countBy(fn ($key) => explode('|', $key)[0]);

        $days = [];
        for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
            $d = $day->toDateString();
            $days[] = ['date' => $d, 'signups' => (int) ($signups[$d] ?? 0), 'active' => (int) ($active[$d] ?? 0)];
        }

        return $days;
    }

    /** Par épreuve : activité de la semaine, réussite (QCM) ou note moyenne (expression), répartition des NCLC estimés. */
    private function skills(): array
    {
        $estimates = Stats::latestEstimates()->groupBy('skill_code');
        $week = now()->subDays(7);
        $answers = DB::table('answers')->join('questions', 'questions.id', '=', 'answers.question_id')
            ->where('answers.answered_at', '>=', $week)
            ->selectRaw('questions.skill_code as skill, COUNT(*) as n, SUM(CASE WHEN answers.is_correct THEN 1 ELSE 0 END) as ok')
            ->groupBy('questions.skill_code')->get()->keyBy('skill');

        $out = [];
        foreach (self::SKILLS as $skill) {
            $rows = $estimates->get($skill, collect());
            $distribution = array_fill_keys(['3', '4', '5', '6', '7', '8', '9', '10'], 0);
            foreach ($rows as $r) {
                $distribution[(string) min(10, $r->nclc ?? Stats::BELOW_4)]++;
            }
            if (in_array($skill, ['co', 'ce'], true)) {
                $a = $answers->get($skill);
                $activity = ['count' => (int) ($a->n ?? 0), 'success_rate' => $a && $a->n ? round($a->ok / $a->n, 3) : null, 'avg_score_20' => null];
            } else {
                $table = $skill === 'ee' ? 'ee_submissions' : 'eo_submissions';
                $q = DB::table($table)->where('created_at', '>=', $week);
                $avg = (clone $q)->where('status', 'done')->avg('score_20');
                $activity = ['count' => $q->count(), 'success_rate' => null, 'avg_score_20' => $avg === null ? null : round((float) $avg, 1)];
            }
            $out[$skill] = [
                'week' => $activity,
                'learners' => $rows->count(),
                'at_target' => $rows->filter(fn ($r) => ($r->nclc ?? 0) >= 7)->count(),
                'distribution' => $distribution,
            ];
        }

        return $out;
    }

    /** Gain moyen de NCLC entre le premier diagnostic et le dernier examen blanc, par épreuve. */
    private function progression(): array
    {
        $first = DB::table('nclc_estimates')->where('source', 'diagnostic')
            ->whereIn('id', DB::table('nclc_estimates')->where('source', 'diagnostic')->selectRaw('MIN(id)')->groupBy('user_id', 'skill_code'))
            ->get(['user_id', 'skill_code', 'nclc'])->keyBy(fn ($r) => $r->user_id.'|'.$r->skill_code);
        $last = DB::table('nclc_estimates')->where('source', 'exam')
            ->whereIn('id', DB::table('nclc_estimates')->where('source', 'exam')->selectRaw('MAX(id)')->groupBy('user_id', 'skill_code'))
            ->get(['user_id', 'skill_code', 'nclc']);

        $gains = [];
        foreach ($last as $r) {
            $start = $first->get($r->user_id.'|'.$r->skill_code);
            if ($start) {
                $gains[$r->skill_code][] = ($r->nclc ?? Stats::BELOW_4) - ($start->nclc ?? Stats::BELOW_4);
            }
        }

        return collect(self::SKILLS)->mapWithKeys(fn ($s) => [$s => [
            'learners' => count($gains[$s] ?? []),
            'avg_gain' => empty($gains[$s]) ? null : round(array_sum($gains[$s]) / count($gains[$s]), 1),
        ]])->all();
    }

    private function alerts(): array
    {
        $minutes = SystemController::heartbeatMinutes();
        $stuck = now()->subMinutes(30);

        return [
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'corrections_failed' => DB::table('ee_submissions')->where('status', 'failed')->where('updated_at', '>=', now()->subDays(7))->count()
                + DB::table('eo_submissions')->where('status', 'failed')->where('updated_at', '>=', now()->subDays(7))->count(),
            'corrections_stuck' => DB::table('ee_submissions')->whereIn('status', ['queued', 'grading'])->where('updated_at', '<', $stuck)->count()
                + DB::table('eo_submissions')->whereIn('status', ['queued', 'grading'])->where('updated_at', '<', $stuck)->count(),
            'cron_stale' => $minutes === null || $minutes > (int) config('cap7.admin.heartbeat_stale_minutes'),
            'ai_key_missing' => config('cap7.ai.driver') === 'claude' && blank(config('cap7.ai.key')),
        ];
    }
}
