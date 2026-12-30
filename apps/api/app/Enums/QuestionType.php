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
    case ProofOrder = 'proof_order';
    case ProofTable = 'proof_table';
    case Graph = 'graph';

    /** Types whose `options` array is required (all others must omit it). */
    public function hasOptions(): bool
    {
        return match ($this) {
            // Proof blocks (statements to order) and a proof table's reason bank.
            self::MultipleChoice, self::MultiSelect, self::ProofOrder, self::ProofTable => true,
            self::TrueFalse, self::ShortAnswer, self::Numeric, self::FillBlank, self::LongAnswer, self::Expression, self::Graph => false,
        };
    }

    /** How many options the type may carry: a proof has more steps than a question has choices. */
    public function maxOptions(): int
    {
        return match ($this) {
            self::ProofOrder, self::ProofTable => 20,
            default => 8,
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
            // ProofOrder: graded against its order rules, but a teacher may
            // accept a valid order the rules did not foresee. ProofTable is
            // only ever graded by hand. Graph: a teacher may accept a
            // plot the key did not foresee.
            self::ShortAnswer, self::LongAnswer, self::FillBlank, self::Expression, self::ProofOrder, self::ProofTable, self::Graph => true,
            self::MultipleChoice, self::MultiSelect, self::TrueFalse, self::Numeric => false,
        };
    }
}
