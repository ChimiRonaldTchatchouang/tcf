<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_json' => 'array',
            'audio_json' => 'array',
            'tags' => 'array',
            'choices_spoken' => 'boolean',
            'has_image' => 'boolean',
        ];
    }

    public function choices(): HasMany
    {
        return $this->hasMany(Choice::class)->orderBy('label');
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function correctLabel(): ?string
    {
        return $this->choices->firstWhere('is_correct', true)?->label;
    }
}
