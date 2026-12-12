<?php

use App\Models\EeTask;
use App\Models\Question;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

function contentFixture(array $override = []): string
{
    $dir = sys_get_temp_dir().'/cap7-content-'.uniqid();
    mkdir("{$dir}/sessions/tcf/ce", 0777, true);
    $items = [];
    $levels = array_merge(array_fill(0, 4, 'A1'), array_fill(0, 6, 'A2'), array_fill(0, 9, 'B1'), array_fill(0, 10, 'B2'), array_fill(0, 6, 'C1'), array_fill(0, 4, 'C2'));
    foreach ($levels as $i => $level) {
        $items[] = [
            'id' => sprintf('tcf-ce-s01-q%02d', $i + 1),
            'position' => $i + 1,
            'cefr' => $level,
            'weight' => config('cap7.weights')[$level],
            'document' => ['kind' => 'texte', 'text' => 'Un texte.'],
            'stem' => 'Que dit le texte ?',
            'choices' => [['label' => 'A', 'text' => 'a'], ['label' => 'B', 'text' => 'b'], ['label' => 'C', 'text' => 'c'], ['label' => 'D', 'text' => 'd']],
            'answer' => 'C',
            'explanation_fr' => 'Parce que.',
        ];
    }
    $session = array_replace(['id' => 'tcf-ce-s01', 'skill' => 'ce', 'number' => 1, 'duration_seconds' => 3600, 'items' => $items], $override);
    file_put_contents("{$dir}/sessions/tcf/ce/session-01.json", json_encode($session));
    mkdir("{$dir}/diagnostic");
    file_put_contents("{$dir}/diagnostic/writing.json", json_encode(['id' => 'diag-ee-01', 'task_no' => 1, 'prompt_fr' => 'Écrivez.', 'min_words' => 80, 'max_words' => 120]));

    return $dir;
}

it('importe une session valide et la tâche d’écrit du diagnostic', function () {
    $this->artisan('content:import', ['--path' => contentFixture()])->assertSuccessful();

    expect(Question::count())->toBe(39)
        ->and(Question::where('ref', 'tcf-ce-s01-q01')->first()->correctLabel())->toBe('C')
        ->and(EeTask::where('context', 'diagnostic')->count())->toBe(1);
});

it('est rejouable sans doublon', function () {
    $dir = contentFixture();
    $this->artisan('content:import', ['--path' => $dir])->assertSuccessful();
    $this->artisan('content:import', ['--path' => $dir])->assertSuccessful();

    expect(Question::count())->toBe(39);
});

it('refuse une session incomplète sans rien importer', function () {
    $this->artisan('content:import', ['--path' => contentFixture(['items' => []])])->assertFailed();

    expect(Question::count())->toBe(0);
});

it('importe le vrai contenu du dépôt sans erreur', function () {
    $this->artisan('content:import')->assertSuccessful();

    expect(Question::where('skill_code', 'ce')->count())->toBeGreaterThan(0);
});

it('reprend la durée réelle des audios de la CO depuis le manifeste', function () {
    $this->artisan('content:import')->assertSuccessful();

    $manifest = json_decode(file_get_contents(base_path('../content/media/co-audio.json')), true);
    $question = Question::where('ref', 'tcf-co-s01-q01')->first();

    expect($question->audio_json['seconds'])->toBe((float) $manifest['items']['tcf-co-s01-q01']['seconds']);
});
