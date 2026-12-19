<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Journal des e-mails automatiques (table email_logs) et désabonnements. */
class EmailController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['nullable', 'string', 'max:24'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $from = now()->subDays(13)->startOfDay();
        $rows = DB::table('email_logs')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, kind, COUNT(*) as n')->groupBy('d', 'kind')->get();
        // Les e-mails de l'équipe (message_<id>) sont regroupés sous « message ».
        $kinds = DB::table('email_logs')->distinct()->orderBy('kind')->pluck('kind')
            ->map(fn ($k) => str_starts_with($k, 'message_') ? 'message' : $k)->unique()->values();
        $series = [];
        for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
            $d = $day->toDateString();
            $series[] = ['date' => $d, 'total' => (int) $rows->where('d', $d)->sum('n'), 'by_kind' => $rows->where('d', $d)->pluck('n', 'kind')->map(fn ($n) => (int) $n)];
        }

        $page = DB::table('email_logs')->leftJoin('users', 'users.id', '=', 'email_logs.user_id')
            ->when($data['kind'] ?? null, fn ($q, $k) => $k === 'message'
                ? $q->where('email_logs.kind', 'like', 'message\\_%')
                : $q->where('email_logs.kind', $k))
            ->orderByDesc('email_logs.id')
            ->select('email_logs.id', 'email_logs.kind', 'email_logs.sent_on', 'email_logs.created_at', 'users.id as user_id', 'users.email', 'users.first_name')
            ->paginate(30);

        $withEmail = DB::table('users')->whereNotNull('email')->count();

        return response()->json([
            'summary' => [
                'today' => DB::table('email_logs')->where('created_at', '>=', now()->startOfDay())->count(),
                'week' => DB::table('email_logs')->where('created_at', '>=', now()->subDays(7))->count(),
                'kinds' => $kinds,
                'opted_out_daily' => DB::table('user_settings')->where('email_daily', false)->count(),
                'opted_out_reminders' => DB::table('user_settings')->where('email_reminders', false)->count(),
                'recipients' => $withEmail,
            ],
            'series' => $series,
            'data' => collect($page->items())->map(fn ($r) => [
                'id' => $r->id, 'kind' => $r->kind, 'sent_on' => $r->sent_on, 'created_at' => $r->created_at,
                'user' => $r->user_id ? ['id' => $r->user_id, 'email' => $r->email, 'first_name' => $r->first_name] : null,
            ]),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
