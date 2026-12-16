<?php

namespace App\Support\Math;

use App\Enums\QuestionType;
use App\Models\Question;

/**
 * Randomized numbers in a question. `questions.params` is
 *
 *     {vars: {a: {min: 2, max: 9, step?: 1}, s: {choices: [1, -1]}},
 *      let?:  {c: "a*b + 1"},
 *      when?: ["a != b", "c > 0"]}
 *
 * Names are one letter (never e). Text fields write `{a}` for a value and
 * `{+a}` for a signed term ("+ 3" or "- 3", so `x {+b}` never reads
 * "x + -3"); only declared names are replaced, so LaTeX braces around any
 * other letter are left alone. A numeric answer's `value` may be a formula
 * over the names ("a*b").
 *
 * Values are drawn from a seed (`attempt-12-q40`, `practice-…`, `print-…`)
 * with xorshift32, so a draw is the same on reload, in the review and on
 * every PHP build; `when` is retried up to TRIES times. The server is the
 * only place that draws: students receive filled-in text.
 */
final class Params
{
    public const MAX_VARS = 10;

    public const MAX_LET = 10;

    public const MAX_WHEN = 10;

    public const MAX_CHOICES = 20;

    public const MAX_ABS = 1e9;

    /** Redraws allowed to satisfy `when`. */
    public const TRIES = 100;

    /** Seeds tried by error(): each must find a draw that satisfies `when`. */
    public const CHECK_DRAWS = 200;

    private const NAME = '/^[a-df-zA-Z]$/';

    /** Text fields a template may appear in. */
    private const TEXT_FIELDS = ['prompt', 'stimulus', 'explanation', 'figure_alt'];

    /** @return array<string, float> name => value */
    public static function draw(array $params, string $seed): array
    {
        $state = crc32($seed) ?: 1;
        $random = function () use (&$state): float {
            $state ^= ($state << 13) & 0xFFFFFFFF;
            $state ^= $state >> 17;
            $state ^= ($state << 5) & 0xFFFFFFFF;
            $state &= 0xFFFFFFFF;

            return $state / 4294967296;
        };

        $values = [];
        for ($try = 0; $try < self::TRIES; $try++) {
            $values = self::once($params, $random);
            if ($values !== null && self::holds($params, $values)) {
                return $values;
            }
        }

        // error() refuses params that cannot be met, so this is a last resort.
        return $values ?? [];
    }

    /** @return array<string, float>|null */
    private static function once(array $params, callable $random): ?array
    {
        $values = [];
        foreach ((array) ($params['vars'] ?? []) as $name => $spec) {
            $spec = (array) $spec;
            if (isset($spec['choices'])) {
                $choices = array_values((array) $spec['choices']);
                $values[$name] = (float) $choices[min(count($choices) - 1, (int) floor($random() * count($choices)))];

                continue;
            }
            $min = (float) $spec['min'];
            $max = (float) $spec['max'];
            $step = (float) ($spec['step'] ?? 1);
            $count = (int) floor(($max - $min) / $step + 1e-9) + 1;
            $pick = min($count - 1, (int) floor($random() * $count));
            $values[$name] = round($min + $pick * $step, 10);
        }
        foreach ((array) ($params['let'] ?? []) as $name => $formula) {
            try {
                $v = MathExpr::evaluate(MathExpr::parse((string) $formula), $values);
            } catch (MathParseError) {
                return null;
            }
            if (! is_finite($v)) {
                return null;
            }
            $values[$name] = round($v, 10);
        }

        return $values;
    }

    private static function holds(array $params, array $values): bool
    {
        foreach ((array) ($params['when'] ?? []) as $condition) {
            try {
                $chain = MathExpr::parseRelation((string) $condition);
            } catch (MathParseError) {
                return false;
            }
            if (count($chain['signs']) !== 1) {
                return false;
            }
            $l = MathExpr::evaluate($chain['sides'][0], $values);
            $r = MathExpr::evaluate($chain['sides'][1], $values);
            if (! is_finite($l) || ! is_finite($r)) {
                return false;
            }
            $eq = abs($l - $r) <= 1e-9 * max(1.0, abs($l), abs($r));
            $ok = match ($chain['signs'][0]) {
                '=' => $eq,
                '!=', '≠' => ! $eq,
                '<' => $l < $r && ! $eq,
                '<=', '≤' => $l < $r || $eq,
                '>' => $l > $r && ! $eq,
                '>=', '≥' => $l > $r || $eq,
                default => false,
            };
            if (! $ok) {
                return false;
            }
        }

        return true;
    }

    /** A value as text: whole numbers bare, others to at most 10 places, no trailing zeros. */
    public static function format(float $value): string
    {
        if (abs($value - round($value)) < 1e-9) {
            $text = (string) (int) round($value);
        } else {
            $text = rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
        }

        return $text === '-0' ? '0' : $text;
    }

    /** Replace `{a}` and `{+a}` for the drawn names; anything else is left as written. */
    public static function fill(?string $text, array $values): ?string
    {
        if ($text === null || $values === []) {
            return $text;
        }

        return preg_replace_callback('/\{(\+?)([a-zA-Z])\}/', function ($m) use ($values, $text) {
            if (! array_key_exists($m[2][0], $values)) {
                return $m[0][0];
            }
            $v = (float) $values[$m[2][0]];
            $out = $m[1][0] === '+' ? ($v < 0 ? '- ' : '+ ').self::format(abs($v)) : self::format($v);
            // In LaTeX the braces are the argument's own (\frac{a}{b}, x^{n},
            // \sqrt{a}): keep them there, drop them in prose ("Solve {a}x").
            $before = substr($text, 0, $m[0][1]);

            return preg_match('/(?:\\\\[a-zA-Z]+|[\^_}])$/', $before) ? '{'.$out.'}' : $out;
        }, $text, -1, $count, PREG_OFFSET_CAPTURE);
    }

    /** The question as drawn for this seed; the same object when it has no params. */
    public static function instance(Question $q, string $seed): Question
    {
        $params = $q->params;

        return is_array($params) && $params !== [] ? self::withValues($q, self::draw($params, $seed)) : $q;
    }

    /** A copy of the question with these values filled in (never saved). */
    public static function withValues(Question $q, ?array $values): Question
    {
        if ($values === null || $values === [] || ! is_array($q->params) || $q->params === []) {
            return $q;
        }
        $copy = clone $q;
        $filled = self::fillFields([
            'type' => $q->type,
            'prompt' => $q->prompt,
            'stimulus' => $q->stimulus,
            'explanation' => $q->explanation,
            'figure_alt' => $q->figure_alt,
            'options' => $q->options,
            'option_explanations' => $q->option_explanations,
            'answer' => $q->answer,
        ], $values);
        unset($filled['type']);
        foreach ($filled as $key => $value) {
            $copy->setAttribute($key, $value);
        }

        return $copy;
    }

    /**
     * Fill a question array (as stored or as submitted by the editor).
     *
     * @param  array<string, mixed>  $q
     * @return array<string, mixed>
     */
    public static function fillFields(array $q, array $values): array
    {
        foreach (self::TEXT_FIELDS as $field) {
            if (isset($q[$field]) && is_string($q[$field])) {
                $q[$field] = self::fill($q[$field], $values);
            }
        }
        foreach (['options', 'option_explanations'] as $field) {
            if (isset($q[$field]) && is_array($q[$field])) {
                $q[$field] = array_map(fn ($t) => is_string($t) ? self::fill($t, $values) : $t, $q[$field]);
            }
        }

        $type = $q['type'] ?? null;
        $type = $type instanceof QuestionType ? $type : QuestionType::tryFrom((string) $type);
        $answer = $q['answer'] ?? null;
        if ($type === QuestionType::Numeric && is_array($answer) && is_string($answer['value'] ?? null)) {
            try {
                $v = MathExpr::evaluate(MathExpr::parse(self::fill($answer['value'], $values)), $values);
                $answer['value'] = is_finite($v) ? round($v, 10) : null;
            } catch (MathParseError) {
                $answer['value'] = null;
            }
        } elseif ($type === QuestionType::Expression && is_array($answer)) {
            foreach (['value', 'latex'] as $key) {
                if (isset($answer[$key]) && is_string($answer[$key])) {
                    $answer[$key] = self::fill($answer[$key], $values);
                }
            }
        } elseif ($type === QuestionType::FillBlank && is_array($answer)) {
            $answer = array_map(fn ($t) => is_string($t) ? self::fill($t, $values) : $t, $answer);
        }
        $q['answer'] = $answer;

        return $q;
    }

    /** Null when the params are well formed and satisfiable; otherwise why not. */
    public static function error(mixed $params): ?string
    {
        if (! is_array($params) || array_is_list($params) && $params !== []) {
            return 'Random numbers must be an object with vars, let and when.';
        }
        if (array_diff(array_keys($params), ['vars', 'let', 'when']) !== []) {
            return 'Random numbers take only vars, let and when.';
        }
        $vars = $params['vars'] ?? null;
        if (! is_array($vars) || $vars === [] || array_is_list($vars) || count($vars) > self::MAX_VARS) {
            return sprintf('Random numbers need 1 to %d named values.', self::MAX_VARS);
        }
        $names = [];
        foreach ($vars as $name => $spec) {
            if (! is_string($name) || ! preg_match(self::NAME, $name)) {
                return 'A random value is named by one letter (not e).';
            }
            if ($error = self::specError($name, $spec)) {
                return $error;
            }
            $names[] = $name;
        }

        $let = $params['let'] ?? [];
        if (! is_array($let) || ($let !== [] && array_is_list($let)) || count($let) > self::MAX_LET) {
            return sprintf('At most %d worked-out values.', self::MAX_LET);
        }
        foreach ($let as $name => $formula) {
            if (! is_string($name) || ! preg_match(self::NAME, $name) || in_array($name, $names, true)) {
                return "A worked-out value needs its own one-letter name ({$name}).";
            }
            if ($error = self::formulaError((string) $name, $formula, $names)) {
                return $error;
            }
            $names[] = $name;
        }

        $when = $params['when'] ?? [];
        if (! is_array($when) || ! array_is_list($when) || count($when) > self::MAX_WHEN) {
            return sprintf('At most %d conditions.', self::MAX_WHEN);
        }
        foreach ($when as $condition) {
            if (! is_string($condition) || mb_strlen($condition) > 200) {
                return 'A condition must be text like a != b.';
            }
            try {
                $chain = MathExpr::parseRelation($condition);
            } catch (MathParseError $e) {
                return "The condition {$condition} does not read: {$e->getMessage()}";
            }
            if (count($chain['signs']) !== 1) {
                return "The condition {$condition} needs exactly one of = != < <= > >=.";
            }
            $unknown = array_diff([...MathExpr::variables($chain['sides'][0]), ...MathExpr::variables($chain['sides'][1])], $names);
            if ($unknown !== []) {
                return "The condition {$condition} uses ".implode(', ', $unknown).', which is not a random value.';
            }
        }

        for ($i = 0; $i < self::CHECK_DRAWS; $i++) {
            $state = crc32("check-{$i}") ?: 1;
            $random = function () use (&$state): float {
                $state ^= ($state << 13) & 0xFFFFFFFF;
                $state ^= $state >> 17;
                $state ^= ($state << 5) & 0xFFFFFFFF;
                $state &= 0xFFFFFFFF;

                return $state / 4294967296;
            };
            $found = false;
            for ($try = 0; $try < self::TRIES && ! $found; $try++) {
                $values = self::once($params, $random);
                $found = $values !== null && self::holds($params, $values);
            }
            if (! $found) {
                return 'The conditions are too hard to meet: widen the ranges or loosen the conditions, or check that a worked-out value never divides by zero.';
            }
        }

        return null;
    }

    private static function specError(string $name, mixed $spec): ?string
    {
        if (! is_array($spec)) {
            return "The random value {$name} needs a range or a list of choices.";
        }
        $isNumber = fn ($n) => (is_int($n) || is_float($n)) && is_finite((float) $n) && abs($n) <= self::MAX_ABS;
        if (array_key_exists('choices', $spec)) {
            $choices = $spec['choices'];
            if (array_diff(array_keys($spec), ['choices']) !== [] || ! is_array($choices) || ! array_is_list($choices)
                || $choices === [] || count($choices) > self::MAX_CHOICES || array_filter($choices, fn ($c) => ! $isNumber($c)) !== []) {
                return sprintf('The random value %s needs 1 to %d numbers to choose from.', $name, self::MAX_CHOICES);
            }

            return null;
        }
        if (array_diff(array_keys($spec), ['min', 'max', 'step']) !== []
            || ! $isNumber($spec['min'] ?? null) || ! $isNumber($spec['max'] ?? null) || $spec['min'] > $spec['max']) {
            return "The random value {$name} needs a lowest and a highest number, lowest first.";
        }
        $step = $spec['step'] ?? 1;
        if (! $isNumber($step) || $step <= 0) {
            return "The random value {$name} needs a step above 0.";
        }
        if (($spec['max'] - $spec['min']) / $step > 1e6) {
            return "The random value {$name} has too many steps between its lowest and highest number.";
        }

        return null;
    }

    public static function formulaError(string $name, mixed $formula, array $names): ?string
    {
        if (! is_string($formula) || trim($formula) === '' || mb_strlen($formula) > 200) {
            return "The worked-out value {$name} needs a formula such as a*b.";
        }
        try {
            $tree = MathExpr::parse($formula);
        } catch (MathParseError $e) {
            return "The formula for {$name} does not read: {$e->getMessage()}";
        }
        $unknown = array_diff(MathExpr::variables($tree), $names);

        return $unknown === [] ? null
            : "The formula for {$name} uses ".implode(', ', $unknown).', which is not defined before it.';
    }

    /** Names a question's params define, in order. */
    public static function names(array $params): array
    {
        return [...array_keys((array) ($params['vars'] ?? [])), ...array_keys((array) ($params['let'] ?? []))];
    }
}
