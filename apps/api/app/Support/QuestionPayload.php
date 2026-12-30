<?php

namespace App\Support;

use App\Models\Question;

final class QuestionPayload
{
    /** @return array<string, mixed> */
    /**
     * `$withParams` (the author only) adds the question's randomized-number
     * settings; everyone else gets a question already drawn by the caller
     * (Params::instance), so `{a}` never reaches a student.
     */
    public static function for(Question $q, bool $withAnswers, bool $withParams = false): array
    {
        $base = [
            'id' => $q->id,
            'position' => $q->position,
            'type' => $q->type,
            'prompt' => $q->prompt,
            'stimulus' => $q->stimulus,
            'figure' => FigurePayload::for($q),
            'options' => $q->options,
            'points' => $q->points,
            'partial_credit' => $q->partial_credit,
            'auto_grade' => $q->auto_grade,
            // Whether the student writes steps (and whether each is checked).
            'work' => $q->work,
            // The grid or number line a graph question is plotted on.
            'graph' => $q->graph,
        ];

        // Keys are ABSENT, not null, when the viewer may not see them -- a
        // null would still announce that there is something to hide. The
        // per-option rationales are answer-revealing (each says whether its
        // option is the right one), so they travel with the answer.
        if ($withParams) {
            $base['params'] = $q->params;
        }

        return $withAnswers
            ? $base + ['answer' => $q->answer, 'explanation' => $q->explanation, 'option_explanations' => $q->option_explanations, 'rubric' => $q->rubric]
            : $base;
    }
}
