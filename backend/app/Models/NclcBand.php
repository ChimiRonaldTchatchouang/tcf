<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Correspondance score → NCLC, publiée par IRCC. Stockée en base car IRCC peut la modifier.
 */
class NclcBand extends Model
{
    public $timestamps = false;

    protected $fillable = ['exam', 'skill_code', 'nclc', 'min_score', 'max_score'];

    protected function casts(): array
    {
        return [
            'nclc' => 'integer',
            'min_score' => 'integer',
            'max_score' => 'integer',
        ];
    }

    /** NCLC correspondant à un score, ou null s'il est sous le NCLC 4. */
    public static function nclcFor(string $exam, string $skill, int $score): ?int
    {
        return static::query()
            ->where('exam', $exam)
            ->where('skill_code', $skill)
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->value('nclc');
    }
}
