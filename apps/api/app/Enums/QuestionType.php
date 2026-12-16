<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case MultiSelect = 'multi_select';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Numeric = 'numeric';
    case FillBlank = 'fill_blank';
    case LongAnswer = 'long_answer';
    case Expression = 'expression';

    /** Types whose `options` array is required (all others must omit it). */
    public function hasOptions(): bool
    {
        return match ($this) {
            self::MultipleChoice, self::MultiSelect => true,
            self::TrueFalse, self::ShortAnswer, self::Numeric, self::FillBlank, self::LongAnswer, self::Expression => false,
        };
    }

    /**
     * Types a teacher may set `awarded` on by hand. Allowlist, every case
     * named: the previous `!== ShortAnswer` denylist is the Role-enum defect
     * class, where the next case added is accepted by default.
     */
    public function allowsManualGrade(): bool
    {
        return match ($this) {
            // Expression: graded by Equivalence, but a teacher may overrule a
            // false "wrong" (an answer outside the sampled domain, say).
            self::ShortAnswer, self::LongAnswer, self::FillBlank, self::Expression => true,
            self::MultipleChoice, self::MultiSelect, self::TrueFalse, self::Numeric => false,
        };
    }
}
