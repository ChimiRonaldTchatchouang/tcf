<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['calibration_json' => 'array'];
    }

    /** Sessions d'examen blanc (cap7.plan.mock_sessions). */
    public function scopeMockExam(Builder $query): Builder
    {
        return $query->whereIn('number', config('cap7.plan.mock_sessions'));
    }

    /** Sessions d'entraînement (cap7.practice.first_session à last_session). */
    public function scopePractice(Builder $query): Builder
    {
        return $query->whereBetween('number', [config('cap7.practice.first_session'), config('cap7.practice.last_session')]);
    }

    public function isPractice(): bool
    {
        return $this->number >= config('cap7.practice.first_session') && $this->number <= config('cap7.practice.last_session');
    }

    /**
     * Numéro montré à l'apprenant : rang parmi les examens blancs (la session 21 s'affiche « Session 11 »),
     * pour une liste continue de 1 à 40.
     */
    public function displayNumber(): int
    {
        $rank = array_search($this->number, config('cap7.plan.mock_sessions'), true);

        return $rank === false ? $this->number : $rank + 1;
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }
}
