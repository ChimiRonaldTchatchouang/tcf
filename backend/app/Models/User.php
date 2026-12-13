<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'email', 'email_verified_at', 'phone', 'phone_verified_at', 'password', 'first_name', 'locale', 'timezone',
        'target_exam', 'target_nclc', 'exam_date', 'minutes_per_day', 'study_time',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'exam_date' => 'date',
            'target_nclc' => 'integer',
            'minutes_per_day' => 'integer',
        ];
    }

    /** Rôle et statut ne sont jamais remplis en masse (absents de $fillable) : seuls l'admin et la commande cap7:admin les changent. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function passes(): HasMany
    {
        return $this->hasMany(Pass::class);
    }

    /** Pass en cours (non retiré, commencé, pas expiré), le plus long d'abord. */
    public function currentPass(): ?Pass
    {
        return $this->passes()->current()->orderByRaw('ends_at IS NULL DESC')->orderByDesc('ends_at')->first();
    }

    /** Accès complet (examens blancs) : pass en cours. Les admins y ont toujours accès. */
    public function hasFullAccess(): bool
    {
        return $this->isAdmin() || $this->currentPass() !== null;
    }

    /** État de l'accès, tel que l'app et l'admin l'affichent. @return array{status: string, ends_at: ?string, since: ?string} */
    public function accessState(): array
    {
        $pass = $this->currentPass();
        if ($pass) {
            return ['status' => 'active', 'ends_at' => $pass->ends_at?->toIso8601String(), 'since' => $pass->starts_at->toIso8601String()];
        }
        $had = $this->passes()->whereNull('revoked_at')->exists();

        return ['status' => $this->isAdmin() ? 'active' : ($had ? 'expired' : 'none'), 'ends_at' => null, 'since' => null];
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

    public function eoSubmissions(): HasMany
    {
        return $this->hasMany(EoSubmission::class);
    }

    public function practiceSessions(): HasMany
    {
        return $this->hasMany(PracticeSession::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /** Date du jour dans le fuseau de l'apprenant. */
    public function localToday(): string
    {
        return now($this->timezone ?: 'Africa/Douala')->toDateString();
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
