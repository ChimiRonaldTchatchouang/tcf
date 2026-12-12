<?php

namespace App\Console\Commands;

use App\Models\EeTask;
use App\Models\EoTask;
use App\Models\ExamSession;
use App\Models\Question;
use App\Support\ContentPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Charge le contenu (sessions CO/CE/EE/EO, tâche d'écrit du diagnostic) depuis content/.
 * Chaque fichier est validé ; un fichier invalide est refusé en entier et signalé.
 * Idempotent : rejouable à chaque déploiement.
 */
class ImportContent extends Command
{
    protected $signature = 'content:import {--path= : Dossier content/ (par défaut : détecté)}';

    protected $description = 'Importe et valide le contenu pédagogique (content/)';

    public function handle(): int
    {
        $root = $this->option('path') ?: ContentPath::root();
        if (! is_dir($root)) {
            $this->error("Dossier de contenu introuvable : {$root}");

            return self::FAILURE;
        }

        $errors = 0;
        $imported = 0;
        $this->audio = $this->audioManifest($root);

        foreach (['co', 'ce'] as $skill) {
            foreach (glob("{$root}/sessions/tcf/{$skill}/session-*.json") ?: [] as $file) {
                $problems = $this->importMcqSession($file, $skill);
                if ($problems === []) {
                    $imported++;
                } else {
                    $errors++;
                    $this->error(basename(dirname($file)).'/'.basename($file).' refusé :');
                    foreach (array_slice($problems, 0, 10) as $p) {
                        $this->line("  - {$p}");
                    }
                }
            }
        }

        foreach (glob("{$root}/sessions/tcf/ee/session-*.json") ?: [] as $file) {
            $problems = $this->importWritingSession($file);
            if ($problems === []) {
                $imported++;
            } else {
                $errors++;
                $this->error('ee/'.basename($file).' refusé :');
                foreach (array_slice($problems, 0, 10) as $p) {
                    $this->line("  - {$p}");
                }
            }
        }

        foreach (glob("{$root}/sessions/tcf/eo/session-*.json") ?: [] as $file) {
            $problems = $this->importSpeakingSession($file);
            if ($problems === []) {
                $imported++;
            } else {
                $errors++;
                $this->error('eo/'.basename($file).' refusé :');
                foreach (array_slice($problems, 0, 10) as $p) {
                    $this->line("  - {$p}");
                }
            }
        }

        $diagnostic = "{$root}/diagnostic/writing.json";
        if (is_file($diagnostic)) {
            $problems = $this->importDiagnosticWriting($diagnostic);
            $problems === [] ? $imported++ : $errors++;
            foreach ($problems as $p) {
                $this->error("diagnostic/writing.json : {$p}");
            }
        }

        $this->info("Contenu importé : {$imported} fichier(s), {$errors} refusé(s).");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return list<string> */
    /** Durées réelles des fichiers audio produits (tools/media/co_audio.py), par identifiant de question. */
    private array $audio = [];

    private function audioManifest(string $root): array
    {
        $file = "{$root}/media/co-audio.json";
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data['items'] ?? null) ? $data['items'] : [];
    }

    private function withAudioDuration(array $item): ?array
    {
        $audio = $item['audio'] ?? null;
        if (is_array($audio) && isset($this->audio[$item['id']]['seconds'])) {
            $audio['seconds'] = (float) $this->audio[$item['id']]['seconds'];
        }

        return $audio;
    }

    private function importMcqSession(string $file, string $skill): array
    {
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            return ['JSON illisible'];
        }

        $levels = config('cap7.cefr_levels');
        $validator = Validator::make($data, [
            'id' => ['required', 'string', 'max:32', 'regex:/^tcf-(co|ce)-s\d{2}$/'],
            'skill' => ['required', Rule::in([$skill])],
            'number' => ['required', 'integer', 'between:1,99'],
            'duration_seconds' => ['required', 'integer', 'min:60'],
            'items' => ['required', 'array', 'size:39'],
            'items.*.id' => ['required', 'string', 'max:48', 'distinct'],
            'items.*.position' => ['required', 'integer', 'between:1,39', 'distinct'],
            'items.*.cefr' => ['required', Rule::in($levels)],
            'items.*.weight' => ['required', 'integer', 'min:1'],
            'items.*.stem' => ['required', 'string'],
            'items.*.choices' => ['required', 'array', 'size:4'],
            'items.*.choices.*.label' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'items.*.answer' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'items.*.explanation_fr' => ['nullable', 'string'],
        ]);

        $problems = $validator->errors()->all();
        if ($skill === 'ce') {
            foreach ($data['items'] ?? [] as $i => $item) {
                if (empty($item['document']['text'])) {
                    $problems[] = "items.{$i} : document.text manquant pour la CE";
                }
            }
        }
        if ($problems !== []) {
            return $problems;
        }

        DB::transaction(function () use ($data, $skill) {
            ExamSession::query()->updateOrCreate(['id' => $data['id']], [
                'exam' => 'tcf',
                'skill_code' => $skill,
                'number' => $data['number'],
                'title' => $data['title'] ?? sprintf('Session %02d', $data['number']),
                'duration_seconds' => $data['duration_seconds'],
                'calibration_json' => $data['calibration'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'content_version' => $data['content_version'] ?? 1,
            ]);

            foreach ($data['items'] as $item) {
                $question = Question::query()->updateOrCreate(['ref' => $item['id']], [
                    'exam_session_id' => $data['id'],
                    'position' => $item['position'],
                    'skill_code' => $skill,
                    'cefr_level' => $item['cefr'],
                    'weight' => $item['weight'],
                    'stem_fr' => $item['stem'],
                    'document_json' => $item['document'] ?? null,
                    'audio_json' => $this->withAudioDuration($item),
                    'choices_spoken' => (bool) ($item['choices_spoken'] ?? false),
                    'has_image' => ! empty($item['document']['image']),
                    'explanation_fr' => $item['explanation_fr'] ?? null,
                    'explanation_en' => $item['explanation_en'] ?? null,
                    'rule_fr' => $item['rule_fr'] ?? null,
                    'rule_en' => $item['rule_en'] ?? null,
                    'tags' => $item['tags'] ?? [],
                    'status' => $item['review_status'] ?? 'draft',
                    'author' => $item['author'] ?? null,
                ]);

                $question->choices()->delete();
                foreach ($item['choices'] as $choice) {
                    $question->choices()->create([
                        'label' => $choice['label'],
                        'text' => $choice['text'] ?? null,
                        'is_correct' => $choice['label'] === $item['answer'],
                    ]);
                }
            }
        });

        return [];
    }

    /** @return list<string> Session d'expression écrite : 3 tâches, leurs documents, la grille. */
    private function importWritingSession(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            return ['JSON illisible'];
        }

        $validator = Validator::make($data, [
            'id' => ['required', 'string', 'max:32', 'regex:/^tcf-ee-s\d{2}$/'],
            'skill' => ['required', Rule::in(['ee'])],
            'number' => ['required', 'integer', 'between:1,99'],
            'duration_seconds' => ['required', 'integer', 'min:60'],
            'rubric.criteria' => ['required', 'array', 'min:1'],
            'rubric.criteria.*.critere' => ['required', 'string'],
            'tasks' => ['required', 'array', 'size:3'],
            'tasks.*.id' => ['required', 'string', 'max:48', 'distinct'],
            'tasks.*.task_no' => ['required', 'integer', 'between:1,3', 'distinct'],
            'tasks.*.prompt_fr' => ['required', 'string'],
            'tasks.*.min_words' => ['required', 'integer', 'min:1'],
            'tasks.*.max_words' => ['required', 'integer'],
            'tasks.*.documents' => ['present', 'array'],
            'tasks.*.documents.*.texte' => ['required', 'string'],
        ]);
        $problems = $validator->errors()->all();
        foreach ($data['tasks'] ?? [] as $i => $task) {
            if (($task['max_words'] ?? 0) <= ($task['min_words'] ?? 0)) {
                $problems[] = "tasks.{$i} : max_words doit dépasser min_words";
            }
        }
        if ($problems !== []) {
            return $problems;
        }

        DB::transaction(function () use ($data) {
            ExamSession::query()->updateOrCreate(['id' => $data['id']], [
                'exam' => 'tcf',
                'skill_code' => 'ee',
                'number' => $data['number'],
                'title' => $data['title'] ?? sprintf('Session %02d', $data['number']),
                'duration_seconds' => $data['duration_seconds'],
                'status' => $data['status'] ?? 'draft',
                'content_version' => $data['content_version'] ?? 1,
            ]);
            foreach ($data['tasks'] as $task) {
                EeTask::query()->updateOrCreate(['ref' => $task['id']], [
                    'context' => 'session',
                    'exam_session_id' => $data['id'],
                    'task_no' => $task['task_no'],
                    'genre' => $task['genre'] ?? null,
                    'prompt_fr' => $task['prompt_fr'],
                    'documents_json' => $task['documents'],
                    'split_hint_fr' => $task['split_hint_fr'] ?? null,
                    'min_words' => $task['min_words'],
                    'max_words' => $task['max_words'],
                    'cefr_target' => $task['cefr_target'] ?? null,
                    'expected_points_json' => $task['expected_points_fr'] ?? [],
                    'useful_expressions_json' => $task['useful_expressions_fr'] ?? [],
                    'model_answer_fr' => $task['model_answer_fr'] ?? null,
                    'rubric_version' => $task['rubric_id'] ?? ($data['rubric']['id'] ?? null),
                    'rubric_json' => $data['rubric']['criteria'],
                ]);
            }
        });

        return [];
    }

    /** @return list<string> Session d'expression orale : 3 tâches, l'examinateur (consigne, relances, fiche de rôle). */
    private function importSpeakingSession(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            return ['JSON illisible'];
        }

        $validator = Validator::make($data, [
            'id' => ['required', 'string', 'max:32', 'regex:/^tcf-eo-s\d{2}$/'],
            'skill' => ['required', Rule::in(['eo'])],
            'number' => ['required', 'integer', 'between:1,99'],
            'duration_seconds' => ['required', 'integer', 'min:60'],
            'rubric.criteria' => ['required', 'array', 'min:1'],
            'tasks' => ['required', 'array', 'size:3'],
            'tasks.*.id' => ['required', 'string', 'max:48', 'distinct'],
            'tasks.*.task_no' => ['required', 'integer', 'between:1,3', 'distinct'],
            'tasks.*.kind' => ['required', Rule::in(['entretien_dirige', 'interaction', 'point_de_vue'])],
            'tasks.*.prompt_fr' => ['required', 'string'],
            'tasks.*.prep_seconds' => ['required', 'integer', 'min:0'],
            'tasks.*.speak_seconds' => ['required', 'integer', 'min:30'],
            'tasks.*.examiner.opening_fr' => ['required', 'string'],
            'tasks.*.examiner.follow_ups_fr' => ['present', 'array'],
        ]);
        $problems = $validator->errors()->all();
        foreach ($data['tasks'] ?? [] as $i => $task) {
            if (($task['kind'] ?? '') === 'interaction' && empty($task['examiner']['role_card_fr'])) {
                $problems[] = "tasks.{$i} : fiche de rôle (role_card_fr) manquante pour l'interaction";
            }
        }
        if ($problems !== []) {
            return $problems;
        }

        DB::transaction(function () use ($data) {
            ExamSession::query()->updateOrCreate(['id' => $data['id']], [
                'exam' => 'tcf',
                'skill_code' => 'eo',
                'number' => $data['number'],
                'title' => $data['title'] ?? sprintf('Session %02d', $data['number']),
                'duration_seconds' => $data['duration_seconds'],
                'status' => $data['status'] ?? 'draft',
                'content_version' => $data['content_version'] ?? 1,
            ]);
            foreach ($data['tasks'] as $task) {
                EoTask::query()->updateOrCreate(['ref' => $task['id']], [
                    'exam_session_id' => $data['id'],
                    'task_no' => $task['task_no'],
                    'kind' => $task['kind'],
                    'name_fr' => $task['name_fr'] ?? null,
                    'prompt_fr' => $task['prompt_fr'],
                    'prep_seconds' => $task['prep_seconds'],
                    'speak_seconds' => $task['speak_seconds'],
                    'opening_fr' => $task['examiner']['opening_fr'],
                    'role_card_fr' => $task['examiner']['role_card_fr'] ?? null,
                    'follow_ups_json' => $task['examiner']['follow_ups_fr'],
                    'expected_points_json' => $task['expected_points_fr'] ?? [],
                    'useful_expressions_json' => $task['useful_expressions_fr'] ?? [],
                    'cefr_target' => $task['cefr_target'] ?? null,
                    'rubric_json' => $data['rubric']['criteria'],
                ]);
            }
        });

        return [];
    }

    /** @return list<string> */
    private function importDiagnosticWriting(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            return ['JSON illisible'];
        }

        $validator = Validator::make($data, [
            'id' => ['required', 'string', 'max:48'],
            'task_no' => ['required', 'integer', 'between:1,3'],
            'prompt_fr' => ['required', 'string'],
            'min_words' => ['required', 'integer', 'min:1'],
            'max_words' => ['required', 'integer', 'gt:min_words'],
            'cefr_target' => ['nullable', Rule::in(config('cap7.cefr_levels'))],
        ]);
        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        EeTask::query()->updateOrCreate(['ref' => $data['id']], [
            'context' => 'diagnostic',
            'task_no' => $data['task_no'],
            'genre' => $data['genre'] ?? null,
            'prompt_fr' => $data['prompt_fr'],
            'min_words' => $data['min_words'],
            'max_words' => $data['max_words'],
            'cefr_target' => $data['cefr_target'] ?? null,
        ]);

        return [];
    }
}
