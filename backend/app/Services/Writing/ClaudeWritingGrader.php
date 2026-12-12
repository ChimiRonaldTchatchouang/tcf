<?php

namespace App\Services\Writing;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Models\EeTask;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;

/**
 * Correction par l'API Claude (SDK officiel PHP) : réflexion adaptative, effort réglable,
 * sortie JSON contrainte par schéma, repli côté serveur si le modèle décline.
 */
class ClaudeWritingGrader implements WritingGrader
{
    /** @param ClientInterface|null $http client HTTP (tests : réponses simulées) */
    public function __construct(private ?ClientInterface $http = null) {}

    public function grade(EeTask $task, string $text, int $wordCount, string $locale): array
    {
        $config = config('cap7.ai');
        if (blank($config['key'])) {
            throw new GradingFailed('unavailable');
        }

        $client = new Client(apiKey: $config['key'], requestOptions: [
            'transporter' => $this->http ?? new GuzzleClient(['timeout' => (float) $config['timeout']]),
            'maxRetries' => 1,
        ]);

        try {
            $message = $client->beta->messages->create(
                maxTokens: (int) $config['max_tokens'],
                model: $config['model'],
                system: [['type' => 'text', 'text' => WritingPrompt::system(), 'cacheControl' => ['type' => 'ephemeral']]],
                messages: [['role' => 'user', 'content' => WritingPrompt::user($task, $text, $wordCount, $locale)]],
                thinking: ['type' => 'adaptive'],
                outputConfig: [
                    'effort' => $config['effort'],
                    'format' => ['type' => 'json_schema', 'schema' => Feedback::schema()],
                ],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIConnectionException $e) {
            throw new GradingFailed('unavailable', retryable: true, previous: $e);
        } catch (APIStatusException $e) {
            // 429, 5xx, surcharge : on réessaie plus tard ; 4xx : la requête elle-même est en cause.
            $status = $e->status ?? 0;
            Log::warning('Correction EE : erreur API', ['status' => $status, 'type' => $e->getType()]);
            throw new GradingFailed('unavailable', retryable: $status === 429 || $status >= 500, previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new GradingFailed('refused');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new GradingFailed('truncated');
        }

        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = json_decode($block->text, true);
                break;
            }
        }

        return [
            'feedback' => Feedback::validate(is_array($json) ? $json : null),
            'model' => $message->model,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
        ];
    }
}
