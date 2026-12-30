<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pass;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comptabilité (recettes des pass) et abonnements en cours (ADR 0010).
 * Recette = montant des pass non retirés ; un pass retiré (erreur, remboursement) est compté à part.
 * Tant que l'agrégateur n'est pas branché, ces montants sont ceux saisis à l'activation manuelle.
 */
class FinanceController extends Controller
{
    /** GET /admin/finances : chiffres clés, recette par mois (12 mois), répartition par source. */
    public function overview(): JsonResponse
    {
        $now = CarbonImmutable::now();
        $kept = fn () => Pass::query()->whereNull('revoked_at');
        $month = $now->startOfMonth();
        $prev = $month->subMonth();

        $total = (int) $kept()->sum('amount_xaf');
        $paying = (int) $kept()->where('amount_xaf', '>', 0)->distinct()->count(DB::raw('COALESCE(user_id, user_email)'));

        $from = $month->subMonths(11);
        $rows = $kept()->where('created_at', '>=', $from)->get(['created_at', 'amount_xaf']);
        $series = [];
        for ($m = $from; $m->lte($month); $m = $m->addMonth()) {
            $in = $rows->filter(fn (Pass $p) => $p->created_at->format('Y-m') === $m->format('Y-m'));
            $series[] = ['date' => $m->toDateString(), 'amount_xaf' => (int) $in->sum('amount_xaf'), 'passes' => $in->count()];
        }

        $subs = $this->subsQuery();

        return response()->json([
            'currency' => 'XAF',
            'offer' => ['price_xaf' => (int) config('cap7.offer.price_xaf'), 'days' => (int) config('cap7.offer.days')],
            'summary' => [
                'month_xaf' => (int) $kept()->where('created_at', '>=', $month)->sum('amount_xaf'),
                'prev_month_xaf' => (int) $kept()->whereBetween('created_at', [$prev, $month])->sum('amount_xaf'),
                'total_xaf' => $total,
                'passes' => $kept()->count(),
                'offered' => $kept()->where('amount_xaf', 0)->count(),
                'paying_learners' => $paying,
                'per_learner_xaf' => $paying > 0 ? (int) round($total / $paying) : 0,
                'refunded_xaf' => (int) Pass::query()->whereNotNull('revoked_at')->sum('amount_xaf'),
                'refunded' => Pass::query()->whereNotNull('revoked_at')->count(),
                'active' => (clone $subs)->where(fn ($q) => $this->active($q, $now))->count(),
                'expiring_7d' => (clone $subs)->where(fn ($q) => $this->expiring($q, $now))->count(),
            ],
            'series' => $series,
            'by_source' => $kept()->selectRaw('source, COUNT(*) as n, SUM(amount_xaf) as xaf')->groupBy('source')->get()
                ->map(fn ($r) => ['source' => $r->source, 'passes' => (int) $r->n, 'amount_xaf' => (int) $r->xaf]),
        ]);
    }

    /** GET /admin/finances/learners : chiffres par apprenant (comptes supprimés compris, sous leur e-mail d'alors). */
    public function learners(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:total,last,passes'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DB::table('passes')
            ->leftJoin('users', 'users.id', '=', 'passes.user_id')
            ->whereNull('passes.revoked_at')
            ->when($data['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('users.email', 'like', $like)
                    ->orWhere('users.first_name', 'like', $like)
                    ->orWhere('passes.user_email', 'like', $like));
            })
            ->groupBy('passes.user_id', 'users.first_name', 'users.email')
            ->selectRaw('passes.user_id, users.first_name, COALESCE(users.email, MAX(passes.user_email)) as email,
                COUNT(*) as passes, SUM(passes.amount_xaf) as total_xaf, MIN(passes.created_at) as first_at, MAX(passes.created_at) as last_at,
                MAX(passes.ends_at) as ends_max, SUM(CASE WHEN passes.ends_at IS NULL THEN 1 ELSE 0 END) as unlimited');

        $sort = ['total' => 'total_xaf', 'last' => 'last_at', 'passes' => 'passes'][$data['sort'] ?? 'total'];
        $page = $query->orderByDesc($sort)->orderByDesc('last_at')->paginate(25);
        $now = now();

        return response()->json([
            'data' => collect($page->items())->map(fn ($r) => [
                'user' => $r->user_id ? ['id' => (int) $r->user_id, 'first_name' => $r->first_name, 'email' => $r->email] : null,
                'email' => $r->email,
                'passes' => (int) $r->passes,
                'total_xaf' => (int) $r->total_xaf,
                'first_at' => $this->iso($r->first_at),
                'last_at' => $this->iso($r->last_at),
                ...$this->remaining($r->ends_max, (int) $r->unlimited, $now),
            ]),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** GET /admin/subscriptions : accès en cours, qui expirent sous 7 jours, ou expirés depuis moins de 60 jours. */
    public function subscriptions(Request $request): JsonResponse
    {
        $subs = $this->subsQuery();
        $data = $request->validate([
            'state' => ['nullable', 'in:active,expiring,expired'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $now = CarbonImmutable::now();
        $state = $data['state'] ?? 'active';

        $counts = [
            'active' => (clone $subs)->where(fn ($q) => $this->active($q, $now))->count(),
            'expiring' => (clone $subs)->where(fn ($q) => $this->expiring($q, $now))->count(),
            'expired' => (clone $subs)->where(fn ($q) => $this->expired($q, $now))->count(),
        ];

        $list = (clone $subs)->where(fn ($q) => $this->{$state}($q, $now))
            ->when($data['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('email', 'like', $like)->orWhere('first_name', 'like', $like));
            })
            ->orderByRaw('unlimited ASC')
            ->when($state === 'expired', fn ($q) => $q->orderByDesc('ends_max'), fn ($q) => $q->orderBy('ends_max'))
            ->paginate(25);

        // « Depuis » : début du pass en cours (les mois ajoutés s'enchaînent, on garde le premier encore valable).
        $ids = collect($list->items())->pluck('user_id');
        $since = DB::table('passes')->whereIn('user_id', $ids)->whereNull('revoked_at')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->groupBy('user_id')->selectRaw('user_id, MIN(starts_at) as since')->pluck('since', 'user_id');

        return response()->json([
            'counts' => $counts,
            'data' => collect($list->items())->map(fn ($r) => [
                'user' => ['id' => (int) $r->user_id, 'first_name' => $r->first_name, 'email' => $r->email, 'status' => $r->status],
                'since' => $this->iso($since[$r->user_id] ?? null),
                'passes' => (int) $r->passes,
                'total_xaf' => (int) $r->total_xaf,
                ...$this->remaining($r->ends_max, (int) $r->unlimited, $now),
            ]),
            'meta' => ['page' => $list->currentPage(), 'pages' => $list->lastPage(), 'total' => $list->total()],
        ]);
    }

    /** GET /admin/finances/export : journal des pass en CSV (tableur). */
    public function export(Request $request): StreamedResponse
    {
        $locale = $request->user()->locale ?: 'fr';
        $name = 'cap7-recettes-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($locale) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : accents lisibles dans Excel.
            fputcsv($out, __('admin.export_columns', [], $locale), ';');
            Pass::query()->leftJoin('users', 'users.id', '=', 'passes.user_id')
                ->leftJoin('users as admins', 'admins.id', '=', 'passes.granted_by')
                ->orderBy('passes.id')
                ->select('passes.*', 'users.first_name', 'users.email as current_email', 'admins.email as admin_email')
                ->chunk(500, function ($passes) use ($out) {
                    foreach ($passes as $p) {
                        fputcsv($out, [
                            $p->id, $p->created_at?->format('Y-m-d H:i'), $p->first_name ?? '', $p->current_email ?? $p->user_email ?? '',
                            $p->amount_xaf ?? 0, $p->source, $p->starts_at?->format('Y-m-d'), $p->ends_at?->format('Y-m-d') ?? '',
                            $p->revoked_at ? $p->revoked_at->format('Y-m-d') : '', $p->admin_email ?? '', $p->note ?? '',
                        ], ';');
                    }
                });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** Une ligne par apprenant ayant (eu) un pass : fin la plus lointaine, pass sans limite, total payé. */
    private function subsQuery(): Builder
    {
        $base = DB::table('passes')->join('users', 'users.id', '=', 'passes.user_id')
            ->whereNull('passes.revoked_at')
            ->groupBy('passes.user_id', 'users.first_name', 'users.email', 'users.status')
            ->selectRaw('passes.user_id, users.first_name, users.email, users.status,
                MAX(passes.ends_at) as ends_max, SUM(CASE WHEN passes.ends_at IS NULL THEN 1 ELSE 0 END) as unlimited,
                SUM(passes.amount_xaf) as total_xaf, COUNT(*) as passes');

        return DB::query()->fromSub($base, 's');
    }

    private function active(Builder $q, CarbonImmutable $now): void
    {
        $q->where('unlimited', '>', 0)->orWhere('ends_max', '>', $now);
    }

    private function expiring(Builder $q, CarbonImmutable $now): void
    {
        $q->where('unlimited', 0)->where('ends_max', '>', $now)->where('ends_max', '<=', $now->addDays(7));
    }

    private function expired(Builder $q, CarbonImmutable $now): void
    {
        $q->where('unlimited', 0)->where('ends_max', '<=', $now)->where('ends_max', '>', $now->subDays(60));
    }

    /** @return array{ends_at: ?string, unlimited: bool, days_left: ?int, state: string} */
    private function remaining(?string $endsMax, int $unlimited, mixed $now): array
    {
        if ($unlimited > 0) {
            return ['ends_at' => null, 'unlimited' => true, 'days_left' => null, 'state' => 'active'];
        }
        $end = $endsMax ? CarbonImmutable::parse($endsMax) : null;
        if (! $end) {
            return ['ends_at' => null, 'unlimited' => false, 'days_left' => null, 'state' => 'none'];
        }
        $active = $end->isAfter($now);
        // Jours restants arrondis au jour supérieur (il reste 3 h → 1 jour) ; négatif = expiré depuis N jours.
        $days = $active ? (int) ceil($now->diffInSeconds($end) / 86400) : -(int) floor($end->diffInSeconds($now) / 86400);

        return [
            'ends_at' => $end->toIso8601String(),
            'unlimited' => false,
            'days_left' => $days,
            'state' => $active ? ($days <= 7 ? 'expiring' : 'active') : 'expired',
        ];
    }

    private function iso(?string $value): ?string
    {
        return $value ? CarbonImmutable::parse($value)->toIso8601String() : null;
    }
}
