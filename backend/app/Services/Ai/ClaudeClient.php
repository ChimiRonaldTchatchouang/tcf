<?php

namespace App\Services\Ai;

use Anthropic\Beta\Messages\BetaMessage;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Services\Writing\GradingFailed;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;

/**
 * Appel à l'API Claude (SDK officiel PHP) partagé par les corrections et l'examinateur vocal :
 * réflexion adaptative, effort explicite, repli côté serveur si le modèle décline.
 */
class ClaudeClient
{
    /** @param ClientInterface|null $http client HTTP (tests : réponses simulées) */
    public function __construct(private ?ClientInterface $http = null) {}

    /**
     * Réponse JSON contrainte par un schéma.
     *
     * @param  array<string, mixed>  $schema
     * @return array{data: ?array<string, mixed>, model: string, input_tokens: int, output_tokens: int}
     *
     * @throws GradingFailed
     */
    public function json(string $system, string $user, array $schema, ?string $effort = null): array
    {
        $message = $this->send($system, $user, [
            'effort' => $effort ?? config('cap7.ai.effort'),
            'format' => ['type' => 'json_schema', 'schema' => $schema],
        ], (int) config('cap7.ai.max_tokens'));

        $data = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $decoded = json_decode($block->text, true);
                $data = is_array($decoded) ? $decoded : null;
                break;
            }
        }

        return [
            'data' => $data,
            'model' => $message->model,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
        ];
    }

    /**
     * Réponse texte courte (examinateur).
     *
     * @throws GradingFailed
     */
    public function text(string $system, string $user, string $effort, int $maxTokens): string
    {
        $message = $this->send($system, $user, ['effort' => $effort], $maxTokens);
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return trim($block->text);
            }
        }

        throw new GradingFailed('invalid_output');
    }

    /** @param array<string, mixed> $outputConfig */
    private function send(string $system, string $user, array $outputConfig, int $maxTokens): BetaMessage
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
                maxTokens: $maxTokens,
                model: $config['model'],
                system: [['type' => 'text', 'text' => $system, 'cacheControl' => ['type' => 'ephemeral']]],
                messages: [['role' => 'user', 'content' => $user]],
                thinking: ['type' => 'adaptive'],
                outputConfig: $outputConfig,
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIConnectionException $e) {
            throw new GradingFailed('unavailable', retryable: true, previous: $e);
        } catch (APIStatusException $e) {
            // 429, 5xx, surcharge : on réessaie plus tard ; autre 4xx : la requête elle-même est en cause.
            $status = $e->status ?? 0;
            Log::warning('API Claude : erreur', ['status' => $status, 'type' => $e->getType()]);
            throw new GradingFailed('unavailable', retryable: $status === 429 || $status >= 500, previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new GradingFailed('refused');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new GradingFailed('truncated');
        }

        return $message;
    }
}
