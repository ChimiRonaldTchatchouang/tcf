<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EoSubmission extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['turns_json' => 'array', 'feedback_json' => 'array', 'graded_at' => 'datetime', 'confidence' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(EoTask::class, 'eo_task_id');
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['done', 'failed'], true);
    }

    /** Ce que le candidat a dit, réplique par réplique. */
    public function candidateText(): string
    {
        return collect($this->turns_json)->where('role', 'candidate')->pluck('text')->implode("\n");
    }
}
