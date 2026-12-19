<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Données de référence uniquement : ce seeder est rejoué à chaque déploiement. */
    public function run(): void
    {
        $this->call([
            SkillSeeder::class,
            NclcBandSeeder::class,
        ]);
    }
}
