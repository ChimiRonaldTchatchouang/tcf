<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'phone', 'phone_verified_at', 'password', 'first_name', 'locale',
        'target_exam', 'target_nclc', 'exam_date', 'minutes_per_day',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'exam_date' => 'date',
            'target_nclc' => 'integer',
            'minutes_per_day' => 'integer',
        ];
    }

    public function nclcEstimates(): HasMany
    {
        return $this->hasMany(NclcEstimate::class);
    }

    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    public function activePlan(): HasOne
    {
        return $this->hasOne(StudyPlan::class)->where('status', 'active')->latestOfMany('generated_at');
    }

    public function eeSubmissions(): HasMany
    {
        return $this->hasMany(EeSubmission::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /** Dernière estimation par épreuve. @return array<string, NclcEstimate> */
    public function latestEstimates(): array
    {
        return $this->nclcEstimates()
            ->orderByDesc('computed_at')
            ->orderByDesc('id')
            ->get()
            ->unique('skill_code')
            ->keyBy('skill_code')
            ->all();
    }
}
