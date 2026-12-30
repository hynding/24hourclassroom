<?php

namespace App\Support;

/**
 * The `responses` body of every endpoint that takes a student's answers:
 * saving an attempt, and checking a practice run. A long_answer textarea
 * invites a paste of any size, so the text shapes are capped here, where
 * every response lands. Other shapes (indices, booleans, numbers) are
 * bounded by their type.
 */
final class ResponseRules
{
    public const MAX = 10000;

    /** One math answer, either spelling. */
    public const MATH_MAX = 1000;

    /** Written steps per question. */
    public const STEPS_MAX = 30;

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'responses' => ['present', 'array'],
            'responses.*' => [function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && mb_strlen($value) > self::MAX) {
                    $fail('A written response may be at most '.self::MAX.' characters.');
                }
                // A proof table: rows of {statement, reason}.
                if (is_array($value) && array_is_list($value) && $value !== [] && is_array($value[0])
                    && (array_key_exists('statement', $value[0]) || array_key_exists('reason', $value[0]))) {
                    if (count($value) > 20) {
                        $fail('A proof may have at most 20 rows.');
                    }
                    foreach ($value as $row) {
                        if (! is_array($row) || array_diff(array_keys($row), ['statement', 'reason']) !== []
                            || array_filter($row, fn ($v) => ! is_string($v) && $v !== null || is_string($v) && mb_strlen($v) > 500) !== []) {
                            $fail('Each proof row holds a statement and a reason of at most 500 characters.');
                            break;
                        }
                    }
                }
                // A graph: points [x, y] or number-line marks; the window is
                // checked when grading.
                if (is_array($value) && array_is_list($value) && $value !== [] && is_array($value[0])
                    && (array_is_list($value[0]) || array_key_exists('from', $value[0]))) {
                    if (count($value) > 10) {
                        $fail('A graph answer holds at most 10 points or marks.');
                    }
                    foreach ($value as $item) {
                        $ok = is_array($item) && (array_is_list($item)
                            ? count($item) === 2 && array_filter($item, fn ($v) => ! is_int($v) && ! is_float($v)) === []
                            : array_diff(array_keys($item), ['from', 'to', 'from_closed', 'to_closed']) === []
                                && array_filter($item, fn ($v) => $v !== null && ! is_int($v) && ! is_float($v) && ! is_bool($v)) === []);
                        if (! $ok) {
                            $fail('Each graph point is [x, y] and each mark {from, to, from_closed, to_closed}.');
                            break;
                        }
                    }
                }
                // The math keyboard's {ascii, latex}: both short strings.
                if (is_array($value) && (array_key_exists('ascii', $value) || array_key_exists('latex', $value))) {
                    foreach (['ascii', 'latex'] as $key) {
                        if (isset($value[$key]) && (! is_string($value[$key]) || mb_strlen($value[$key]) > self::MATH_MAX)) {
                            $fail('A math answer may be at most '.self::MATH_MAX.' characters.');
                        }
                    }
                    if (array_diff(array_keys($value), ['ascii', 'latex']) !== []) {
                        $fail('A math answer holds only ascii and latex.');
                    }
                }
            }],
            // Shown work, per question: a list of math steps.
            'work' => ['sometimes', 'array'],
            'work.*' => ['nullable', 'array', 'list', 'max:'.self::STEPS_MAX],
            'work.*.*' => ['array:ascii,latex'],
            'work.*.*.ascii' => ['nullable', 'string', 'max:'.self::MATH_MAX],
            'work.*.*.latex' => ['nullable', 'string', 'max:'.self::MATH_MAX],
        ];
    }
}
