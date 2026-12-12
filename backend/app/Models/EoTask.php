<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EoTask extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'follow_ups_json' => 'array',
            'expected_points_json' => 'array',
            'useful_expressions_json' => 'array',
            'rubric_json' => 'array',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function isInteraction(): bool
    {
        return $this->kind === 'interaction';
    }
}
