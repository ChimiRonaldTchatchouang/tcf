<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['code' => 'co', 'name_fr' => 'Compréhension orale', 'name_en' => 'Listening'],
            ['code' => 'ce', 'name_fr' => 'Compréhension écrite', 'name_en' => 'Reading'],
            ['code' => 'ee', 'name_fr' => 'Expression écrite', 'name_en' => 'Writing'],
            ['code' => 'eo', 'name_fr' => 'Expression orale', 'name_en' => 'Speaking'],
        ];

        foreach ($skills as $skill) {
            Skill::query()->updateOrCreate(['code' => $skill['code']], $skill);
        }
    }
}
