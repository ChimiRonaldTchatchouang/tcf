<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiagnosticQuestionResource;
use App\Models\EeTask;
use App\Models\Question;
use App\Services\Diagnostic\AdaptiveDiagnostic;
use App\Services\Diagnostic\AnswerGrader;
use App\Services\Diagnostic\ScoreEstimator;
use App\Services\Planning\PlanGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Diagnostic gratuit, sans compte et sans état serveur : le navigateur garde les réponses. */
class DiagnosticController extends Controller
{
    public function __construct(
        private readonly AdaptiveDiagnostic $diagnostic,
        private readonly AnswerGrader $grader,
    ) {}

    /** POST /diagnostic/step : corrige la dernière réponse et renvoie la question suivante. */
    public function step(Request $request): JsonResponse
    {
        $perSkill = (int) config('cap7.diagnostic.items_per_skill');
        $data = $request->validate([
            'skill' => ['required', 'in:co,ce'],
            'answers' => ['present', 'array', "max:{$perSkill}"],
            'answers.*.item' => ['required', 'string', 'max:48', 'distinct'],
            'answers.*.choice' => ['required', 'in:A,B,C,D'],
        ]);

        $graded = $this->grader->grade($data['skill'], $data['answers']);

        $feedback = null;
        if ($last = $graded->last()) {
            $question = Question::query()->where('ref', $last->ref)->first();
            $english = $request->getPreferredLanguage(['fr', 'en']) === 'en';
            $feedback = [
                'item' => $last->ref,
                'correct' => $last->correct,
                'answer' => $last->answer,
                'explanation' => $english && $question->explanation_en ? $question->explanation_en : $question->explanation_fr,
                'rule' => $english && $question->rule_en ? $question->rule_en : $question->rule_fr,
            ];
        }

        $next = null;
        if ($graded->count() < $perSkill) {
            $level = $this->diagnostic->nextLevel($data['skill'], $graded);
            $question = $level ? $this->diagnostic->pickQuestion($data['skill'], $level, $graded->pluck('ref')->all()) : null;
            $next = $question ? new DiagnosticQuestionResource($question->load('choices')) : null;
        }

        return response()->json([
            'feedback' => $feedback,
            'next' => $next,
            'answered' => $graded->count(),
            'total' => $perSkill,
        ]);
    }

    /** GET /diagnostic/writing : consigne de la mini-expression écrite. */
    public function writing(): JsonResponse
    {
        $task = EeTask::query()->where('context', 'diagnostic')->orderBy('id')->first();
        abort_unless($task, 404);

        return response()->json([
            'task' => $task->ref,
            'prompt' => $task->prompt_fr,
            'min_words' => $task->min_words,
            'max_words' => $task->max_words,
        ]);
    }

    /** POST /diagnostic/result : NCLC estimé par épreuve et feuille de route. */
    public function result(Request $request, ScoreEstimator $estimator, PlanGenerator $planner): JsonResponse
    {
        $perSkill = (int) config('cap7.diagnostic.items_per_skill');
        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.co' => ['present', 'array', "max:{$perSkill}"],
            'answers.ce' => ['present', 'array', "max:{$perSkill}"],
            'answers.*.*.item' => ['required', 'string', 'max:48'],
            'answers.*.*.choice' => ['required', 'in:A,B,C,D'],
            'profile.exam_date' => ['required', 'date', 'after:today', 'before:+2 years'],
            'profile.target_nclc' => ['required', 'integer', 'between:4,10'],
            'profile.minutes_per_day' => ['required', 'in:10,20,30'],
            'writing.words' => ['nullable', 'integer', 'min:0', 'max:2000'],
        ]);

        $skills = [];
        foreach (['co', 'ce'] as $skill) {
            $skills[$skill] = $estimator->estimate($skill, $this->grader->grade($skill, $data['answers'][$skill]));
        }
        // L'expression écrite sera corrigée par IA (jalon J5) : pas d'estimation inventée en attendant.
        $skills['ee'] = ['status' => 'pending', 'words' => $data['writing']['words'] ?? null];

        $target = (int) $data['profile']['target_nclc'];
        $plan = $planner->generate(
            CarbonImmutable::today(),
            CarbonImmutable::parse($data['profile']['exam_date']),
            ['co' => $target, 'ce' => $target, 'ee' => $target],
            ['co' => $skills['co']['nclc'] ?? 3, 'ce' => $skills['ce']['nclc'] ?? 3, 'ee' => null],
            (int) $data['profile']['minutes_per_day'],
        );

        return response()->json([
            'target_nclc' => $target,
            'skills' => $skills,
            'plan' => $plan,
        ]);
    }
}
