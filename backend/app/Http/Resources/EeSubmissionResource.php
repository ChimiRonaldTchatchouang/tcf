<?php

namespace App\Http\Resources;

use App\Models\EeSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EeSubmissionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var EeSubmission $s */
        $s = $this->resource;
        $done = $s->status === 'done';

        return [
            'uuid' => $s->uuid,
            'context' => $s->context,
            'status' => $s->status,
            'error' => $s->error,
            'word_count' => $s->word_count,
            'text' => $s->text,
            'score_20' => $done ? $s->score_20 : null,
            'nclc' => $done ? $s->nclc : null,
            'feedback' => $done ? $s->feedback_json : null,
            'submitted_at' => $s->created_at?->toIso8601String(),
            'graded_at' => $s->graded_at?->toIso8601String(),
            'task' => $s->task ? [
                ...(new EeTaskResource($s->task))->toArray($request),
                'model_answer' => $done ? $s->task->model_answer_fr : null,
                'expected_points' => $done ? ($s->task->expected_points_json ?? []) : [],
            ] : null,
        ];
    }
}
