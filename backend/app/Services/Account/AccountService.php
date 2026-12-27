<?php

namespace App\Services\Account;

use App\Models\EeSubmission;
use App\Models\EeTask;
use App\Models\NclcEstimate;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Diagnostic\DiagnosticAssessment;
use App\Services\Writing\WritingService;
use App\Support\Words;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountService
{
    public function __construct(private readonly DiagnosticAssessment $assessment) {}

    /**
     * Crée le compte. L'objectif et le diagnostic sont facultatifs : sans eux, le compte part avec
     * les valeurs par défaut (NCLC 7, 20 min par jour, pas de date) et le test se fait depuis l'app.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, string $email): User
    {
        return DB::transaction(function () use ($data, $email) {
            $user = User::query()->create([
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $data['password'],
                'first_name' => trim($data['first_name']),
                'locale' => $data['locale'] ?? 'fr',
                'target_exam' => 'tcf',
            ]);
            $user->settings()->create();

            if (! empty($data['profile'])) {
                $this->applyDiagnostic($user, $data['profile'], $data['diagnostic'] ?? null);
            }

            return $user->refresh(); // valeurs par défaut de la base (fuseau, heure de séance, objectif)
        });
    }

    /**
     * Rattache au compte l'objectif et le diagnostic (fait avant ou après l'inscription).
     * Les réponses sont recorrigées ici : on ne fait jamais confiance à un score envoyé par le navigateur.
     *
     * @param  array<string, mixed>  $profile
     * @param  array<string, mixed>|null  $diagnostic
     */
    public function applyDiagnostic(User $user, array $profile, ?array $diagnostic): User
    {
        return DB::transaction(function () use ($user, $profile, $diagnostic) {
            $user->forceFill([
                'target_nclc' => (int) $profile['target_nclc'],
                'exam_date' => $profile['exam_date'],
                'minutes_per_day' => (int) $profile['minutes_per_day'],
            ])->save();

            if ($diagnostic && (count($diagnostic['answers']['co']) + count($diagnostic['answers']['ce'])) > 0) {
                $text = trim((string) ($diagnostic['writing'] ?? ''));
                $result = $this->assessment->assess(
                    $diagnostic['answers'],
                    $profile['exam_date'],
                    $user->target_nclc,
                    $user->minutes_per_day,
                );
                foreach (['co', 'ce'] as $skill) {
                    $s = $result['skills'][$skill];
                    NclcEstimate::query()->create([
                        'user_id' => $user->id,
                        'skill_code' => $skill,
                        'source' => 'diagnostic',
                        'score' => $s['score'],
                        'score_low' => $s['low'],
                        'score_high' => $s['high'],
                        'nclc' => $s['nclc'],
                        'computed_at' => now(),
                    ]);
                }
                $this->storePlan($user, $result['plan']);

                $task = EeTask::query()->where('context', 'diagnostic')->first();
                if ($text !== '' && $task) {
                    // Correction par IA en file d'attente ; la note arrive par e-mail.
                    app(WritingService::class)->submit($user, $task, $text, 'diagnostic');
                } elseif ($text !== '') {
                    // Pas de consigne importée : le texte est gardé, sans correction possible.
                    EeSubmission::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'user_id' => $user->id,
                        'context' => 'diagnostic',
                        'text' => $text,
                        'word_count' => Words::count($text),
                        'status' => 'pending',
                    ]);
                }
            } else {
                $this->regeneratePlan($user);
            }

            return $user->refresh();
        });
    }

    /** Recalcule la feuille de route (changement de date, d'objectif ou nouvelle estimation). */
    public function regeneratePlan(User $user): ?StudyPlan
    {
        if (! $user->exam_date || $user->exam_date->isPast()) {
            return null;
        }
        $estimates = $user->latestEstimates();
        $plan = $this->assessment->plan(
            $user->exam_date->toDateString(),
            $user->target_nclc,
            $user->minutes_per_day,
            [
                'co' => $estimates['co']->nclc ?? null,
                'ce' => $estimates['ce']->nclc ?? null,
                'ee' => $estimates['ee']->nclc ?? null,
            ],
        );

        return $this->storePlan($user, $plan);
    }

    /** @param  array<string, mixed>  $plan */
    private function storePlan(User $user, array $plan): StudyPlan
    {
        $user->studyPlans()->where('status', 'active')->update(['status' => 'replaced']);

        return $user->studyPlans()->create([
            'exam_date' => $plan['exam_date'],
            'target_nclc' => $user->target_nclc,
            'start_nclc_json' => $plan['gaps'],
            'weeks' => $plan['weeks'],
            'realistic' => $plan['realistic'],
            'suggested_target' => $plan['suggested_target'],
            'schedule_json' => $plan['schedule'],
            'status' => 'active',
            'generated_at' => now(),
        ]);
    }
}
