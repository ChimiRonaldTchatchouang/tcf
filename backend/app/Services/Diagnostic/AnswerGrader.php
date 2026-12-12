<?php

namespace App\Services\Diagnostic;

use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AnswerGrader
{
    /**
     * @param  list<array{item: string, choice: string}>  $answers
     * @return Collection<int, GradedAnswer>
     */
    public function grade(string $skill, array $answers): Collection
    {
        $refs = array_column($answers, 'item');
        $questions = Question::query()
            ->with('choices')
            ->where('skill_code', $skill)
            ->whereIn('ref', $refs)
            ->get()
            ->keyBy('ref');

        $unknown = array_diff($refs, $questions->keys()->all());
        if ($unknown !== []) {
            throw ValidationException::withMessages(['answers' => __('diagnostic.unknown_item')]);
        }

        return collect($answers)->map(function (array $a) use ($questions) {
            $q = $questions[$a['item']];
            $answer = (string) $q->correctLabel();

            return new GradedAnswer($q->ref, $q->cefr_level, $a['choice'] === $answer, $answer);
        });
    }
}
