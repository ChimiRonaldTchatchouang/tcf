<?php

use App\Models\ExamSession;
use App\Models\Pass;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    // Requêtes « venant du front » : Sanctum active la session (cookie), comme en vrai.
    ->beforeEach(fn () => $this->withHeader('Referer', 'http://localhost/app/'))
    ->in('Feature');

/** Crée une petite banque de questions : $perLevel questions par niveau, bonne réponse A. */
function makeQuestionBank(string $skill, int $perLevel = 3, array $levels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], ?int $session = null): void
{
    $sessionId = null;
    if ($session !== null) {
        $sessionId = sprintf('tcf-%s-s%02d', $skill, $session);
        ExamSession::query()->firstOrCreate(['id' => $sessionId], [
            'exam' => 'tcf', 'skill_code' => $skill, 'number' => $session, 'title' => "Session {$session}",
            'duration_seconds' => 3600, 'status' => 'published',
        ]);
    }
    foreach ($levels as $level) {
        for ($i = 1; $i <= $perLevel; $i++) {
            $q = Question::query()->create([
                'ref' => $session === null ? "test-{$skill}-{$level}-{$i}" : "test-{$skill}-s{$session}-{$level}-{$i}",
                'exam_session_id' => $sessionId,
                'skill_code' => $skill,
                'cefr_level' => $level,
                'weight' => config('cap7.weights')[$level],
                'stem_fr' => "Question {$level} {$i}",
                'document_json' => ['kind' => 'texte', 'text' => 'Texte de test'],
                'explanation_fr' => 'Explication',
                'rule_fr' => 'Règle',
            ]);
            foreach (['A', 'B', 'C', 'D'] as $label) {
                $q->choices()->create(['label' => $label, 'text' => "Choix {$label}", 'is_correct' => $label === 'A']);
            }
        }
    }
}

/** Accès complet (offre unique) : nécessaire pour lancer un examen blanc. */
function grantAccess(User $user): Pass
{
    return Pass::query()->create(['user_id' => $user->id, 'starts_at' => now()->subMinute(), 'ends_at' => now()->addDays(30)]);
}
