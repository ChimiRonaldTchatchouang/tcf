<?php

namespace App\Console\Commands;

use App\Models\EeTask;
use App\Services\Writing\GradingFailed;
use App\Services\Writing\WritingGrader;
use App\Support\Words;
use Illuminate\Console\Command;

/** Vérifie la clé et le modèle : corrige un court texte d'exemple et affiche la note (aucune donnée d'apprenant). */
class AiTest extends Command
{
    protected $signature = 'cap7:ai-test';

    protected $description = 'Teste la correction de l’expression écrite par l’API Claude';

    public function handle(WritingGrader $grader): int
    {
        $task = new EeTask([
            'task_no' => 1,
            'genre' => 'courriel amical',
            'prompt_fr' => 'Écrivez un message à un ami pour l’inviter à votre anniversaire samedi prochain. (60 à 120 mots)',
            'min_words' => 60,
            'max_words' => 120,
            'cefr_target' => 'A2-B1',
        ]);
        $text = "Salut Marc,\n\nJ'espère que tu vas bien. Samedi prochain, je fête mon anniversaire chez moi à partir de 19 heures. "
            ."Il y aura mes amis de l'université et ma famille. On va manger un bon ndolé, écouter de la musique et danser. "
            ."Est-ce que tu peux venir ? Si tu veux, tu peux amener ta copine. Dis-moi avant jeudi pour que je prépare assez de nourriture.\n\nÀ bientôt,\nPaul";

        $start = microtime(true);
        try {
            $result = $grader->grade($task, $text, Words::count($text), 'fr');
        } catch (GradingFailed $e) {
            $this->error("Échec de la correction : {$e->reason}. Vérifie la clé (deploy/configure-ai.sh) et le journal storage/logs.");

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Correction reçue en %.0f s : %d/20 (modèle %s, %s jetons en entrée, %s en sortie).',
            microtime(true) - $start,
            $result['feedback']['score_20'],
            $result['model'],
            $result['input_tokens'] ?? '?',
            $result['output_tokens'] ?? '?',
        ));
        $this->line($result['feedback']['summary']);

        return self::SUCCESS;
    }
}
