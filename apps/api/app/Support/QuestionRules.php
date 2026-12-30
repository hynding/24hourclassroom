<?php

namespace App\Support;

use App\Enums\QuestionType;
use App\Support\Math\Equivalence;
use App\Support\Math\MathExpr;
use App\Support\Math\Graph;
use App\Support\Math\Params;
use Illuminate\Validation\Rule;

final class QuestionRules
{
    /**
     * The length limits, in ONE place. TestDraftSchema and the
     * create_test_draft MCP tool read these; QuestionShapesTest asserts
     * the draft schema's maxLengths equal them.
     */
    public const PROMPT_MAX = 4000;

    public const STIMULUS_MAX = 4000;

    public const OPTION_MAX = 500;

    /** A question picture's alt text: what a screen reader says instead. */
    public const FIGURE_ALT_MAX = 500;

    public const OPTION_EXPLANATION_MAX = 600;

    public const EXPLANATION_MAX = 5000;

    /** short_answer and long_answer model answers. */
    public const TEXT_ANSWER_MAX = 2000;

    /** fill_blank: at most this many accepted strings, each at most this long. */
    public const BLANK_ANSWERS_MAX = 10;

    public const BLANK_ANSWER_MAX = 100;

    /** long_answer points, inclusive. */
    public const LONG_ANSWER_POINTS_MIN = 4;

    public const LONG_ANSWER_POINTS_MAX = 10;

    public const RUBRIC_MAX = 10;

    public const RUBRIC_TEXT_MAX = 300;

    /** The blank marker a fill_blank prompt must contain. */
    public const BLANK = '____';

    /** Field-level rules; the per-type shape is checked by shapeError(). */
    public static function rules(): array
    {
        return [
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::enum(QuestionType::class)],
            'questions.*.prompt' => ['required', 'string', 'max:'.self::PROMPT_MAX],
            'questions.*.stimulus' => ['nullable', 'string', 'max:'.self::STIMULUS_MAX],
            'questions.*.figure_id' => ['nullable', 'integer'],
            'questions.*.figure_alt' => ['nullable', 'required_with:questions.*.figure_id', 'string', 'max:'.self::FIGURE_ALT_MAX],
            'questions.*.options' => ['nullable', 'array', 'min:2', 'max:20'],
            'questions.*.options.*' => ['string', 'max:'.self::OPTION_MAX],
            'questions.*.option_explanations' => ['nullable', 'array', 'max:20'],
            'questions.*.option_explanations.*' => ['nullable', 'string', 'max:'.self::OPTION_EXPLANATION_MAX],
            'questions.*.answer' => ['present'],
            'questions.*.points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'questions.*.partial_credit' => ['nullable', 'boolean'],
            'questions.*.auto_grade' => ['nullable', 'boolean'],
            'questions.*.explanation' => ['nullable', 'string', 'max:'.self::EXPLANATION_MAX],
            'questions.*.params' => ['nullable', 'array'],
            'questions.*.work' => ['nullable', 'array:required,check'],
            'questions.*.work.required' => ['sometimes', 'boolean'],
            'questions.*.work.check' => ['sometimes', 'boolean'],
            'questions.*.graph' => ['nullable', 'array'],
            'questions.*.rubric' => ['nullable', 'array', 'max:'.self::RUBRIC_MAX],
            'questions.*.rubric.*' => ['array:text,points'],
            'questions.*.rubric.*.text' => ['required', 'string', 'max:'.self::RUBRIC_TEXT_MAX],
            'questions.*.rubric.*.points' => ['required', 'numeric', 'gt:0', 'max:100'],
        ];
    }

    /**
     * Null when the question's options/answer match its type; otherwise the
     * message to attach to `questions.{i}`.
     */
    public static function shapeError(array $q): ?string
    {
        $type = QuestionType::tryFrom((string) ($q['type'] ?? ''));
        if ($type === null) {
            return null; // Rule::enum already reported it.
        }

        // A rubric shares out the question's points exactly.
        if (! empty($q['rubric']) && is_array($q['rubric'])) {
            $sum = array_sum(array_map(fn ($r) => is_array($r) && is_numeric($r['points'] ?? null) ? (float) $r['points'] : 0, $q['rubric']));
            if (abs($sum - (float) ($q['points'] ?? 1)) > 1e-9) {
                return 'The rubric\'s points must add up to the question\'s points.';
            }
        }

        // A graph question carries its window; no other type does.
        if ($type === QuestionType::Graph) {
            if ($error = Graph::configError($q['graph'] ?? null)) {
                return $error;
            }
            if (! empty($q['params'])) {
                return 'Random numbers do not apply to graph questions yet.';
            }
        } elseif (! empty($q['graph'])) {
            return 'Only graph questions take a graph setting.';
        }

        // Randomized numbers: the params must hold, and the question must be
        // valid as drawn (a numeric formula, an expression key, accepted
        // blanks), checked on a few draws.
        if (! empty($q['params'])) {
            if ($error = Params::error($q['params'])) {
                return $error;
            }
            $value = is_array($q['answer'] ?? null) ? ($q['answer']['value'] ?? null) : null;
            if ($type === QuestionType::Numeric && is_string($value)
                && ($error = Params::formulaError('the answer', $value, Params::names($q['params'])))) {
                return $error;
            }
            $fixed = $q;
            unset($fixed['params']);
            foreach (['sample-1', 'sample-2', 'sample-3', 'sample-4', 'sample-5'] as $seed) {
                $values = Params::draw($q['params'], $seed);
                if ($error = self::shapeError(Params::fillFields($fixed, $values))) {
                    return 'With '.self::describe($values).': '.$error;
                }
            }

            return null;
        }

        $options = $q['options'] ?? null;
        $answer = $q['answer'] ?? null;
        $rationales = $q['option_explanations'] ?? null;

        if ($type->hasOptions()) {
            if (! is_array($options) || count($options) < 2 || count($options) > $type->maxOptions()) {
                return 'This question type needs between 2 and '.$type->maxOptions().' options.';
            }
            // TestWriter array_values() the options, so an associative object
            // ({"1":"a","0":"b"}) would be silently re-ordered and the answer
            // index would then point at a DIFFERENT option than the author
            // sent. Reject the shape instead of storing a wrong answer key.
            if (! array_is_list($options)) {
                return 'Options must be a list.';
            }
            foreach ($options as $option) {
                if (! is_string($option) || trim($option) === '') {
                    return 'Every option must be a non-empty string.';
                }
            }
            // The rationales are parallel to the options: same length, same
            // order, a string (possibly empty) per option.
            if ($rationales !== null) {
                if (! is_array($rationales) || ! array_is_list($rationales) || count($rationales) !== count($options)) {
                    return 'Option explanations must be a list with one entry per option.';
                }
                foreach ($rationales as $rationale) {
                    if ($rationale !== null && ! is_string($rationale)) {
                        return 'Every option explanation must be a string.';
                    }
                }
            }
        } elseif ($options !== null) {
            return 'This question type does not take options.';
        } elseif ($rationales !== null) {
            return 'This question type does not take option explanations.';
        }

        if (($q['partial_credit'] ?? false) && ! in_array($type, [QuestionType::MultiSelect, QuestionType::ProofOrder], true)) {
            return 'Partial credit applies to select-all and proof-block questions only.';
        }

        if (array_key_exists('auto_grade', $q) && $q['auto_grade'] === false && $type !== QuestionType::FillBlank) {
            return 'Only fill-in-the-blank questions can switch off automatic grading.';
        }

        if ($type === QuestionType::LongAnswer) {
            $points = $q['points'] ?? 1;
            if (! is_int($points) || $points < self::LONG_ANSWER_POINTS_MIN || $points > self::LONG_ANSWER_POINTS_MAX) {
                return sprintf('A long answer is worth between %d and %d points.', self::LONG_ANSWER_POINTS_MIN, self::LONG_ANSWER_POINTS_MAX);
            }
        }

        if ($type === QuestionType::FillBlank && ! str_contains((string) ($q['prompt'] ?? ''), self::BLANK)) {
            return 'A fill-in-the-blank prompt must contain the blank marker '.self::BLANK.'.';
        }

        $count = is_array($options) ? count($options) : 0;
        $isIndex = fn ($i) => is_int($i) && $i >= 0 && $i < $count;
        $isNumber = fn ($n) => is_int($n) || is_float($n);
        $isText = fn ($s, int $max) => is_string($s) && trim($s) !== '' && mb_strlen($s) <= $max;

        return match ($type) {
            QuestionType::MultipleChoice => $isIndex($answer) ? null : 'The answer must be the index of one option.',
            QuestionType::MultiSelect => (
                is_array($answer)
                && $answer !== []
                && array_is_list($answer)
                && count($answer) === count(array_unique($answer))
                && array_reduce($answer, fn ($ok, $i) => $ok && $isIndex($i), true)
            ) ? null : 'The answer must be a non-empty list of distinct option indices.',
            QuestionType::TrueFalse => is_bool($answer) ? null : 'The answer must be true or false.',
            QuestionType::ShortAnswer, QuestionType::LongAnswer => $isText($answer, self::TEXT_ANSWER_MAX)
                ? null
                : sprintf('The answer must be a non-empty expected answer of at most %d characters.', self::TEXT_ANSWER_MAX),
            QuestionType::Numeric => (
                is_array($answer)
                && array_diff(array_keys($answer), ['value', 'tolerance']) === []
                && array_key_exists('value', $answer) && $isNumber($answer['value'])
                && (! array_key_exists('tolerance', $answer) || ($isNumber($answer['tolerance']) && $answer['tolerance'] >= 0))
            ) ? null : 'The answer must be {value, tolerance >= 0}.',
            QuestionType::Expression => self::expressionError($answer),
            QuestionType::ProofOrder => self::proofOrderError($answer, $count),
            QuestionType::ProofTable => self::proofTableError($answer),
            QuestionType::Graph => Graph::answerError($q['graph'], $answer),
            QuestionType::FillBlank => (
                is_array($answer)
                && $answer !== []
                && array_is_list($answer)
                && count($answer) <= self::BLANK_ANSWERS_MAX
                && array_reduce($answer, fn ($ok, $s) => $ok && $isText($s, self::BLANK_ANSWER_MAX), true)
                && count($answer) === count(array_unique(array_map('trim', $answer)))
            ) ? null : sprintf('The answer must be a list of 1 to %d distinct accepted strings.', self::BLANK_ANSWERS_MAX),
        };
    }

    public const PROOF_ROWS_MAX = 20;

    public const PROOF_STATEMENT_MAX = 500;

    public const PROOF_REASON_MAX = 300;

    /**
     * A proof_order answer: the blocks that belong in the proof, each with
     * the blocks that must come before it (a DAG, so any order that respects
     * it is right, as in Illinois's Proof Blocks). Blocks left out are
     * distractors.
     */
    private static function proofOrderError(mixed $answer, int $count): ?string
    {
        if (! is_array($answer) || ! array_is_list($answer) || count($answer) < 2) {
            return 'The answer must list at least two blocks as {block, after}.';
        }
        $blocks = [];
        foreach ($answer as $row) {
            if (! is_array($row) || array_diff(array_keys($row), ['block', 'after']) !== []
                || ! is_int($row['block'] ?? null) || $row['block'] < 0 || $row['block'] >= $count) {
                return 'Each answer row is {block, after} with block the index of one block.';
            }
            if (in_array($row['block'], $blocks, true)) {
                return 'A block is listed twice in the answer.';
            }
            $blocks[] = $row['block'];
        }
        $after = [];
        foreach ($answer as $row) {
            $deps = $row['after'] ?? [];
            if (! is_array($deps) || ! array_is_list($deps)) {
                return 'A block\'s after must be a list of block indices.';
            }
            foreach ($deps as $d) {
                if (! in_array($d, $blocks, true) || $d === $row['block']) {
                    return 'A block may only come after other blocks of the proof.';
                }
            }
            $after[$row['block']] = array_values(array_unique($deps));
        }
        // No cycles: some order must satisfy every rule.
        $placed = [];
        while (count($placed) < count($after)) {
            $next = array_filter(array_keys($after), fn ($b) => ! in_array($b, $placed, true) && array_diff($after[$b], $placed) === []);
            if ($next === []) {
                return 'The order rules go round in a circle: no order can meet them all.';
            }
            $placed[] = reset($next);
        }

        return null;
    }

    /** A proof_table answer: the model proof, rows of {statement, reason}, for the grader. */
    private static function proofTableError(mixed $answer): ?string
    {
        if (! is_array($answer) || ! array_is_list($answer) || $answer === [] || count($answer) > self::PROOF_ROWS_MAX) {
            return sprintf('The answer must be a model proof of 1 to %d rows.', self::PROOF_ROWS_MAX);
        }
        foreach ($answer as $row) {
            if (! is_array($row) || array_diff(array_keys($row), ['statement', 'reason']) !== []
                || ! is_string($row['statement'] ?? null) || trim($row['statement']) === '' || mb_strlen($row['statement']) > self::PROOF_STATEMENT_MAX
                || ! is_string($row['reason'] ?? null) || trim($row['reason']) === '' || mb_strlen($row['reason']) > self::PROOF_REASON_MAX) {
                return 'Each model proof row is {statement, reason}, both written.';
            }
        }

        return null;
    }

    /** "a = 3, b = -2", for an error about one draw. */
    private static function describe(array $values): string
    {
        return implode(', ', array_map(fn ($k, $v) => $k.' = '.Params::format((float) $v), array_keys($values), $values));
    }

    /** Variable names an expression answer may declare: one letter (never e, Euler's number) or a Greek name. */
    public const VARIABLE = '/^(?:[a-df-zA-Z]|theta|alpha|beta|phi)$/';

    /** Null when `$answer` is a gradable expression answer (App\Support\Math\Equivalence), else why not. */
    public static function expressionError(mixed $answer): ?string
    {
        $shape = 'The answer must be {kind, value} with optional vars, domain, form and tolerance.';
        if (! is_array($answer) || array_is_list($answer)
            || array_diff(array_keys($answer), ['kind', 'value', 'latex', 'vars', 'domain', 'form', 'tolerance']) !== []) {
            return $shape;
        }
        if (! in_array($answer['kind'] ?? null, Equivalence::KINDS, true)) {
            return 'The answer kind must be one of: '.implode(', ', Equivalence::KINDS).'.';
        }
        $value = $answer['value'] ?? null;
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > MathExpr::MAX_LENGTH) {
            return 'The answer value must be math of at most '.MathExpr::MAX_LENGTH.' characters.';
        }
        if (array_key_exists('latex', $answer) && $answer['latex'] !== null
            && (! is_string($answer['latex']) || mb_strlen($answer['latex']) > ResponseRules::MATH_MAX)) {
            return 'The answer latex must be a string of at most '.ResponseRules::MATH_MAX.' characters.';
        }
        if (array_key_exists('vars', $answer)) {
            $vars = $answer['vars'];
            if (! is_array($vars) || ! array_is_list($vars) || count($vars) > 6
                || array_filter($vars, fn ($v) => ! is_string($v) || ! preg_match(self::VARIABLE, $v)) !== []) {
                return 'Variables are up to six single letters (not e) or theta, alpha, beta, phi.';
            }
        }
        if (array_key_exists('domain', $answer)) {
            $d = $answer['domain'];
            $num = fn ($n) => (is_int($n) || is_float($n)) && abs($n) <= 1e6;
            if (! is_array($d) || ! array_is_list($d) || count($d) !== 2 || ! $num($d[0]) || ! $num($d[1]) || $d[0] >= $d[1]) {
                return 'The domain must be [low, high] with low below high.';
            }
        }
        if (array_key_exists('form', $answer) && $answer['form'] !== null) {
            if (! in_array($answer['form'], Equivalence::FORMS, true)) {
                return 'The form must be one of: '.implode(', ', Equivalence::FORMS).'.';
            }
            if ($answer['kind'] !== 'expression') {
                return 'A required form applies to expression answers only.';
            }
        }
        if (array_key_exists('tolerance', $answer)) {
            $t = $answer['tolerance'];
            if (! (is_int($t) || is_float($t)) || $t < 0) {
                return 'The tolerance must be a number of 0 or more.';
            }
        }

        return Equivalence::answerError($answer);
    }
}
