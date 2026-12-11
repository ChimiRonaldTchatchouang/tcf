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
}
