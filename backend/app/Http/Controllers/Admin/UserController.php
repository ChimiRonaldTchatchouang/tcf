<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\Audit;
use App\Services\Admin\Stats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Candidats : liste filtrée, fiche, suspension, suppression réelle. */
class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', 'in:active,suspended'],
            'role' => ['nullable', 'in:learner,admin'],
            'access' => ['nullable', 'in:active,none'],
            'activity' => ['nullable', 'in:today,week,month,inactive7,never'],
            'exam_within' => ['nullable', 'integer', 'in:30,60,90'],
            'target_nclc' => ['nullable', 'integer', 'between:4,10'],
            'sort' => ['nullable', 'in:recent,active,exam_date'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = User::query()
            ->when($data['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($term))).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(email) LIKE ?', [$like])->orWhereRaw('LOWER(first_name) LIKE ?', [$like]));
            })
            ->when($data['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($data['role'] ?? null, fn (Builder $q, $v) => $q->where('role', $v))
            ->when($data['access'] ?? null, function (Builder $q, string $v) {
                $current = fn ($p) => $p->whereNull('revoked_at')->where('starts_at', '<=', now())
                    ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
                $v === 'active' ? $q->whereHas('passes', $current) : $q->whereDoesntHave('passes', $current);
            })
            ->when($data['target_nclc'] ?? null, fn (Builder $q, $v) => $q->where('target_nclc', $v))
            ->when($data['exam_within'] ?? null, fn (Builder $q, $v) => $q->whereBetween('exam_date', [now()->toDateString(), now()->addDays((int) $v)->toDateString()]))
            ->when($data['activity'] ?? null, fn (Builder $q, $v) => match ($v) {
                'today' => $q->where('last_active_at', '>=', now()->startOfDay()),
                'week' => $q->where('last_active_at', '>=', now()->subDays(7)),
                'month' => $q->where('last_active_at', '>=', now()->subDays(30)),
                'inactive7' => $q->where('last_active_at', '<', now()->subDays(7)),
                'never' => $q->whereNull('last_active_at'),
            });

        match ($data['sort'] ?? 'recent') {
            'active' => $query->orderByRaw('last_active_at IS NULL')->orderByDesc('last_active_at'),
            'exam_date' => $query->orderByRaw('exam_date IS NULL')->orderBy('exam_date'),
            default => $query->orderByDesc('id'),
        };

        $page = $query->paginate(25);
        $estimates = Stats::latestEstimates($page->pluck('id')->all())->groupBy('user_id');

        return response()->json([
            'data' => $page->getCollection()->map(fn (User $u) => [
                ...$this->summary($u),
                'nclc' => $estimates->get($u->id, collect())->mapWithKeys(fn ($e) => [$e->skill_code => $e->nclc])->all(),
            ])->values(),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(User $user, Audit $audit): JsonResponse
    {
        $audit->log('user.viewed', 'user', $user->id, $user->email);
        $plan = $user->activePlan;
        $answers = DB::table('answers')->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as n, SUM(CASE WHEN is_correct THEN 1 ELSE 0 END) as ok')->first();
        $sessions = DB::table('exam_sessions')->pluck('title', 'id');

        return response()->json([
            // Historique des pass (comptabilité de cet apprenant), du plus récent au plus ancien.
            'passes' => $user->passes()->orderByDesc('id')->get()->map(fn ($p) => [
                'id' => $p->id, 'amount_xaf' => (int) $p->amount_xaf, 'source' => $p->source,
                'starts_at' => $p->starts_at?->toIso8601String(), 'ends_at' => $p->ends_at?->toIso8601String(),
                'revoked_at' => $p->revoked_at?->toIso8601String(), 'created_at' => $p->created_at?->toIso8601String(),
                'note' => $p->note,
            ]),
            'user' => [
                ...$this->summary($user),
                'locale' => $user->locale,
                'timezone' => $user->timezone,
                'minutes_per_day' => $user->minutes_per_day,
                'study_time' => $user->study_time,
                'suspended_at' => $user->suspended_at?->toIso8601String(),
                'settings' => [
                    'email_daily' => (bool) ($user->settings->email_daily ?? true),
                    'email_reminders' => (bool) ($user->settings->email_reminders ?? true),
                ],
            ],
            'estimates' => $user->nclcEstimates()->orderBy('computed_at')->get()->map(fn ($e) => [
                'skill' => $e->skill_code, 'source' => $e->source, 'nclc' => $e->nclc, 'score' => $e->score,
                'at' => $e->computed_at->toIso8601String(),
            ]),
            'plan' => $plan ? [
                'exam_date' => $plan->exam_date->toDateString(), 'target_nclc' => $plan->target_nclc, 'weeks' => $plan->weeks,
                'realistic' => (bool) $plan->realistic, 'suggested_target' => $plan->suggested_target,
                'generated_at' => $plan->generated_at->toIso8601String(),
            ] : null,
            'totals' => [
                'answers' => (int) $answers->n,
                'success_rate' => $answers->n ? round($answers->ok / $answers->n, 3) : null,
                'practice_sessions' => $user->practiceSessions()->whereNotNull('finished_at')->count(),
                'exams' => $user->examAttempts()->whereNotNull('submitted_at')->count(),
                'ee' => $user->eeSubmissions()->count(),
                'eo' => $user->eoSubmissions()->count(),
            ],
            'practice' => $user->practiceSessions()->latest('started_at')->limit(20)->get()->map(fn ($s) => [
                'skill' => $s->skill_code, 'kind' => $s->kind, 'total' => $s->total, 'correct' => $s->correct,
                'started_at' => $s->started_at->toIso8601String(), 'finished' => $s->finished_at !== null,
            ]),
            'exams' => $user->examAttempts()->latest('started_at')->limit(20)->get()->map(fn ($a) => [
                'uuid' => $a->uuid, 'skill' => $a->skill_code, 'session' => $a->exam_session_id, 'title' => $sessions[$a->exam_session_id] ?? null,
                'score' => $a->score, 'nclc' => $a->nclc, 'late' => (bool) $a->late,
                'started_at' => $a->started_at->toIso8601String(), 'submitted_at' => $a->submitted_at?->toIso8601String(),
            ]),
            'writing' => $user->eeSubmissions()->latest('id')->limit(20)->get()->map(fn ($s) => [
                'id' => $s->id, 'context' => $s->context, 'status' => $s->status, 'error' => $s->error, 'score_20' => $s->score_20,
                'nclc' => $s->nclc, 'word_count' => $s->word_count, 'created_at' => $s->created_at?->toIso8601String(),
            ]),
            'speaking' => $user->eoSubmissions()->latest('id')->limit(20)->get()->map(fn ($s) => [
                'id' => $s->id, 'context' => $s->context, 'status' => $s->status, 'error' => $s->error, 'score_20' => $s->score_20,
                'nclc' => $s->nclc, 'word_count' => $s->word_count, 'created_at' => $s->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function suspend(Request $request, User $user, Audit $audit): JsonResponse
    {
        $this->notSelf($request, $user);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);
        if (! $user->isSuspended()) {
            $user->forceFill(['status' => 'suspended', 'suspended_at' => now()])->save();
            $this->signOut($user);
            $audit->log('user.suspended', 'user', $user->id, $user->email, array_filter(['reason' => $data['reason'] ?? null]));
        }

        return response()->json(['user' => $this->summary($user->fresh())]);
    }

    public function reactivate(User $user, Audit $audit): JsonResponse
    {
        if ($user->isSuspended()) {
            $user->forceFill(['status' => 'active', 'suspended_at' => null])->save();
            $audit->log('user.reactivated', 'user', $user->id, $user->email);
        }

        return response()->json(['user' => $this->summary($user->fresh())]);
    }

    /** Suppression réelle, comme DELETE /me : l'admin retape l'adresse pour confirmer. */
    public function destroy(Request $request, User $user, Audit $audit): JsonResponse
    {
        $this->notSelf($request, $user);
        $data = $request->validate(['confirm_email' => ['required', 'string']]);
        if (mb_strtolower(trim($data['confirm_email'])) !== mb_strtolower((string) $user->email)) {
            throw ValidationException::withMessages(['confirm_email' => __('admin.confirm_email_mismatch')]);
        }
        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['confirm_email' => __('admin.revoke_first')]);
        }
        $audit->log('user.deleted', 'user', $user->id, $user->email);
        $this->signOut($user);
        DB::transaction(fn () => $user->delete());

        return response()->json(null, 204);
    }

    /** @return array<string, mixed> */
    private function summary(User $u): array
    {
        return [
            'id' => $u->id,
            'first_name' => $u->first_name,
            'email' => $u->email,
            'role' => $u->role,
            'status' => $u->status,
            'target_exam' => $u->target_exam,
            'target_nclc' => $u->target_nclc,
            'exam_date' => $u->exam_date?->toDateString(),
            'created_at' => $u->created_at?->toIso8601String(),
            'last_active_at' => $u->last_active_at?->toIso8601String(),
            'access' => $u->accessState(),
        ];
    }

    private function notSelf(Request $request, User $user): void
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => __('admin.not_self')]);
        }
    }

    /** Ferme toutes les sessions ouvertes du compte (pilote de session `database`). */
    private function signOut(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
