<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyPlan extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'start_nclc_json' => 'array',
            'schedule_json' => 'array',
            'realistic' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    /** Semaine du plan en cours à cette date (la première si le plan n'a pas commencé). @return array<string, mixed>|null */
    public function weekOn(string $date): ?array
    {
        $week = null;
        foreach ($this->schedule_json as $w) {
            if ($w['starts_on'] <= $date) {
                $week = $w;
            }
        }

        return $week ?? ($this->schedule_json[0] ?? null);
    }

    /** Prochain examen blanc à partir de cette date. @return array{skill: string, session: int, due_on: string}|null */
    public function nextMockFrom(string $date): ?array
    {
        $next = null;
        foreach ($this->mockExams() as $m) {
            if ($m['due_on'] >= $date && (! $next || $m['due_on'] < $next['due_on'])) {
                $next = $m;
            }
        }

        return $next;
    }

    /** @return list<array{skill: string, session: int, due_on: string}> */
    public function mockExams(): array
    {
        return array_merge(...array_map(fn ($w) => $w['mock_exams'], $this->schedule_json ?: [['mock_exams' => []]]));
    }
}
