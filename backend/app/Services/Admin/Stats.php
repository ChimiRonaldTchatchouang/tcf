<?php

namespace App\Services\Admin;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Calculs partagés du tableau de bord (requêtes portables MySQL / SQLite). */
class Stats
{
    /** NCLC sous 4 : rangé dans la case « 3 » pour les moyennes et la répartition. */
    public const BELOW_4 = 3;

    /** @return array{today: int, week: int, month: int} */
    public static function windows(string $table, string $column, ?callable $scope = null): array
    {
        $count = function (Carbon $from) use ($table, $column, $scope) {
            $q = DB::table($table)->where($column, '>=', $from);
            if ($scope) {
                $scope($q);
            }

            return $q->count();
        };

        return [
            'today' => $count(now()->startOfDay()),
            'week' => $count(now()->subDays(7)),
            'month' => $count(now()->subDays(30)),
        ];
    }

    /**
     * Dernière estimation de chaque candidat pour chaque épreuve.
     *
     * @return Collection<int, object{user_id: int, skill_code: string, nclc: ?int, source: string}>
     */
    public static function latestEstimates(?array $userIds = null): Collection
    {
        $latest = DB::table('nclc_estimates')->selectRaw('MAX(id) as id')->groupBy('user_id', 'skill_code');
        if ($userIds !== null) {
            $latest->whereIn('user_id', $userIds);
        }

        return DB::table('nclc_estimates')->whereIn('id', $latest)->get(['user_id', 'skill_code', 'nclc', 'source']);
    }

    /** Coût estimé en dollars d'un nombre de jetons, au prix public du modèle (prix d'Opus si inconnu). */
    public static function cost(?string $model, int $input, int $output): float
    {
        $prices = config('cap7.admin.ai_prices');
        [$in, $out] = $prices[$model] ?? $prices['claude-opus-5-5'];

        return ($input * $in + $output * $out) / 1_000_000;
    }
}
