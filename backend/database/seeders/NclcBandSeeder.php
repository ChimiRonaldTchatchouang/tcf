<?php

namespace Database\Seeders;

use App\Models\NclcBand;
use Illuminate\Database\Seeder;

/**
 * Équivalences TCF Canada → NCLC publiées par IRCC (vérifiées le 11/12/2026).
 * https://www.canada.ca/fr/immigration-refugies-citoyennete/services/etudier-canada/travail/apres-obtention-diplome/admissibilite/resultats-linguistique.html
 */
class NclcBandSeeder extends Seeder
{
    /** @var array<string, array<int, array{0:int,1:int}>> */
    private const TCF = [
        'ce' => [10 => [549, 699], 9 => [524, 548], 8 => [499, 523], 7 => [453, 498], 6 => [406, 452], 5 => [375, 405], 4 => [342, 374]],
        'co' => [10 => [549, 699], 9 => [523, 548], 8 => [503, 522], 7 => [458, 502], 6 => [398, 457], 5 => [369, 397], 4 => [331, 368]],
        'ee' => [10 => [16, 20], 9 => [14, 15], 8 => [12, 13], 7 => [10, 11], 6 => [7, 9], 5 => [6, 6], 4 => [4, 5]],
        'eo' => [10 => [16, 20], 9 => [14, 15], 8 => [12, 13], 7 => [10, 11], 6 => [7, 9], 5 => [6, 6], 4 => [4, 5]],
    ];

    public function run(): void
    {
        foreach (self::TCF as $skill => $bands) {
            foreach ($bands as $nclc => [$min, $max]) {
                NclcBand::query()->updateOrCreate(
                    ['exam' => 'tcf', 'skill_code' => $skill, 'nclc' => $nclc],
                    ['min_score' => $min, 'max_score' => $max],
                );
            }
        }
    }
}
