<?php

namespace App\Services\Writing;

use Illuminate\Support\Facades\Validator;

/**
 * Schéma de la correction attendue de l'IA (écrit et oral), et sa validation. Le schéma JSON est envoyé en
 * « structured output » ; la validation ici vérifie en plus les bornes que le schéma ne porte pas.
 */
class Feedback
{
    /** Critères de l'écrit. */
    public const CRITERIA = ['task', 'coherence', 'lexicon', 'grammar'];

    /** Critères de l'oral. */
    public const SPEAKING_CRITERIA = ['task', 'fluency', 'lexicon', 'grammar'];

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function schema(array $keys = self::CRITERIA): array
    {
        $str = ['type' => 'string'];

        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['score_20', 'criteria', 'summary', 'strengths', 'annotations', 'improved_version', 'next_steps'],
            'properties' => [
                'score_20' => ['type' => 'integer', 'description' => 'Note globale de 0 à 20.'],
                'criteria' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['key', 'score', 'comment'],
                        'properties' => [
                            'key' => ['type' => 'string', 'enum' => $keys],
                            'score' => ['type' => 'integer', 'description' => 'De 0 à 5.'],
                            'comment' => $str,
                        ],
                    ],
                ],
                'summary' => $str,
                'strengths' => ['type' => 'array', 'items' => $str],
                'annotations' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['excerpt', 'problem', 'correction', 'rule'],
                        'properties' => ['excerpt' => $str, 'problem' => $str, 'correction' => $str, 'rule' => $str],
                    ],
                ],
                'improved_version' => $str,
                'next_steps' => ['type' => 'array', 'items' => $str],
            ],
        ];
    }

    /**
     * Vérifie et normalise la correction. Rejette ce qui est incomplet plutôt que de deviner.
     *
     * @param  array<string, mixed>|null  $data
     * @param  list<string>  $keys
     * @return array<string, mixed>
     *
     * @throws GradingFailed
     */
    public static function validate(?array $data, array $keys = self::CRITERIA): array
    {
        if ($data === null) {
            throw new GradingFailed('invalid_output');
        }
        $v = Validator::make($data, [
            'score_20' => ['required', 'integer', 'between:0,20'],
            'criteria' => ['required', 'array', 'size:4'],
            'criteria.*.key' => ['required', 'distinct', 'in:'.implode(',', $keys)],
            'criteria.*.score' => ['required', 'integer', 'between:0,5'],
            'criteria.*.comment' => ['required', 'string', 'max:1200'],
            'summary' => ['required', 'string', 'max:1500'],
            'strengths' => ['present', 'array', 'max:5'],
            'strengths.*' => ['string', 'max:500'],
            'annotations' => ['present', 'array', 'max:15'],
            'annotations.*.excerpt' => ['required', 'string', 'max:400'],
            'annotations.*.problem' => ['required', 'string', 'max:600'],
            'annotations.*.correction' => ['required', 'string', 'max:400'],
            'annotations.*.rule' => ['present', 'string', 'max:600'],
            'improved_version' => ['required', 'string', 'max:6000'],
            'next_steps' => ['required', 'array', 'min:1', 'max:5'],
            'next_steps.*' => ['string', 'max:500'],
        ]);
        if ($v->fails()) {
            throw new GradingFailed('invalid_output');
        }

        $criteria = collect($data['criteria'])->keyBy('key');

        return [
            'score_20' => (int) $data['score_20'],
            'criteria' => array_map(fn ($key) => [
                'key' => $key,
                'score' => (int) $criteria[$key]['score'],
                'comment' => $criteria[$key]['comment'],
            ], $keys),
            'summary' => $data['summary'],
            'strengths' => array_values($data['strengths']),
            'annotations' => array_map(fn ($a) => [
                'excerpt' => $a['excerpt'], 'problem' => $a['problem'], 'correction' => $a['correction'], 'rule' => $a['rule'],
            ], $data['annotations']),
            'improved_version' => $data['improved_version'],
            'next_steps' => array_slice(array_values($data['next_steps']), 0, 3),
        ];
    }
}
