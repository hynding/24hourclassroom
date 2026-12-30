<?php

namespace App\Support\Math;

/**
 * Whether a student's math answer equals the teacher's, the way WeBWorK
 * checks it: evaluate both at random points and compare. No computer
 * algebra system is needed, which shared PHP hosting could not run anyway.
 *
 * An answer is `{kind, value, vars?, domain?, form?, tolerance?}`:
 *
 * - `expression`: 2(x+3) equals 2x+6 and 6+2x.
 * - `equation`: y = 2x + 1 equals 2x - y = -1. The two sides' difference
 *   must be a constant non-zero multiple of the teacher's.
 * - `point`: (2, -5), each coordinate an expression, in order.
 * - `list`: solutions in any order ("x = 2 or x = -3", "2, -3"), no extras
 *   and no repeats; `none` matches "none", "no solution" and ∅.
 *
 * `form` (expression only) also asks for a way of writing it: `exact` (no
 * decimals), `factored`, `expanded`, `lowest_terms` (an integer or a/b in
 * lowest terms). Points are drawn from a generator seeded by the teacher's
 * answer, so a regrade always draws the same points.
 */
final class Equivalence
{
    public const KINDS = ['expression', 'equation', 'point', 'list'];

    public const FORMS = ['exact', 'factored', 'expanded', 'lowest_terms'];

    public const SAMPLES = 12;

    /** At least this many of the samples must evaluate for the teacher's answer to be gradable. */
    public const MIN_VALID = 6;

    public const NONE_WORDS = ['none', 'no solution', 'no solutions', 'no real solution', 'no real solutions', '∅', '{}'];

    /** The student's text: a typed string, or the keyboard's {ascii, latex}. */
    public static function responseText(mixed $response): ?string
    {
        if (is_string($response)) {
            return $response;
        }
        if (is_array($response) && isset($response['ascii']) && is_string($response['ascii'])) {
            return $response['ascii'];
        }

        return null;
    }

    /** Whether `$response` matches `$answer` (the stored answer object). */
    public static function matches(array $answer, mixed $response): bool
    {
        $text = self::responseText($response);
        if ($text === null || trim($text) === '' || mb_strlen($text) > MathExpr::MAX_LENGTH) {
            return false;
        }
        try {
            return match ($answer['kind'] ?? 'expression') {
                'expression' => self::expression($answer, $text),
                'equation' => self::equation($answer, $text),
                'point' => self::point($answer, $text),
                'list' => self::list($answer, $text),
                default => false,
            };
        } catch (MathParseError) {
            return false;
        }
    }

    /**
     * Null when the teacher's answer can be graded, else why not: it must
     * parse as its kind and evaluate at enough of the sample points.
     */
    public static function answerError(array $answer): ?string
    {
        $value = (string) ($answer['value'] ?? '');
        try {
            switch ($answer['kind'] ?? 'expression') {
                case 'expression':
                    return self::evaluable(MathExpr::parse($value), $answer);
                case 'equation':
                    $rel = MathExpr::parseRelation($value);
                    if ($rel['signs'] !== ['=']) {
                        return 'An equation answer needs exactly one = sign.';
                    }

                    return self::evaluable(['-', $rel['sides'][0], $rel['sides'][1]], $answer);
                case 'point':
                    $list = MathExpr::parseList($value);
                    if (! $list['wrapped'] || count($list['items']) < 2) {
                        return 'A point answer looks like (2, -5).';
                    }
                    foreach (self::plainItems($list) as $tree) {
                        if ($why = self::evaluable($tree, $answer)) {
                            return $why;
                        }
                    }

                    return null;
                case 'list':
                    if (self::isNone($value)) {
                        return null;
                    }
                    foreach (self::listItems($value) as $tree) {
                        if ($why = self::evaluable($tree, $answer)) {
                            return $why;
                        }
                    }

                    return null;
            }
        } catch (MathParseError $e) {
            return 'The answer could not be read: '.$e->getMessage();
        }

        return 'Unknown answer kind.';
    }

    // --- kinds ---------------------------------------------------------------

    private static function expression(array $answer, string $text): bool
    {
        $student = MathExpr::parse($text);
        $teacher = MathExpr::parse((string) $answer['value']);
        if (! self::same($teacher, $student, $answer)) {
            return false;
        }

        return self::hasForm($student, $answer['form'] ?? null);
    }

    private static function equation(array $answer, string $text): bool
    {
        $s = MathExpr::parseRelation($text);
        $t = MathExpr::parseRelation((string) $answer['value']);
        if ($s['signs'] !== ['='] || $t['signs'] !== ['=']) {
            return false;
        }
        $fs = ['-', $s['sides'][0], $s['sides'][1]];
        $ft = ['-', $t['sides'][0], $t['sides'][1]];
        $ratio = null;
        foreach (self::points($answer, [$fs, $ft]) as $vars) {
            $a = MathExpr::evaluate($ft, $vars);
            $b = MathExpr::evaluate($fs, $vars);
            if (! is_finite($a)) {
                continue;
            }
            if (! is_finite($b)) {
                return false;
            }
            if (abs($a) < 1e-9) {
                if (abs($b) > 1e-6) {
                    return false;
                }

                continue;
            }
            $r = $b / $a;
            if (abs($r) < 1e-9) {
                return false;
            }
            if ($ratio === null) {
                $ratio = $r;
            } elseif (! self::close($ratio, $r, 0)) {
                return false;
            }
        }

        return $ratio !== null;
    }

    private static function point(array $answer, string $text): bool
    {
        $s = MathExpr::parseList($text);
        $t = MathExpr::parseList((string) $answer['value']);
        if (! $s['wrapped'] || count($s['items']) !== count($t['items'])) {
            return false;
        }
        $ts = self::plainItems($t);
        $ss = self::plainItems($s);
        foreach ($ts as $i => $tree) {
            if (! self::same($tree, $ss[$i], $answer)) {
                return false;
            }
        }

        return true;
    }

    private static function list(array $answer, string $text): bool
    {
        $teacherNone = self::isNone((string) $answer['value']);
        if ($teacherNone || self::isNone($text)) {
            return $teacherNone && self::isNone($text);
        }
        $ts = self::listItems((string) $answer['value']);
        $ss = self::listItems($text);
        if (count($ts) !== count($ss)) {
            return false;
        }
        // Each teacher item claims one student item; n is small.
        $left = $ss;
        foreach ($ts as $tree) {
            $hit = null;
            foreach ($left as $k => $candidate) {
                if (self::same($tree, $candidate, $answer)) {
                    $hit = $k;
                    break;
                }
            }
            if ($hit === null) {
                return false;
            }
            unset($left[$hit]);
        }

        return true;
    }

    // --- helpers -------------------------------------------------------------

    private static function isNone(string $text): bool
    {
        $t = strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        $t = preg_replace('/^[a-z]\s*=\s*/', '', $t);

        return in_array(rtrim($t, '.'), self::NONE_WORDS, true);
    }

    /** List items as expressions, each "x = 2" read as its value 2. @return list<array> */
    private static function listItems(string $text): array
    {
        $out = [];
        foreach (MathExpr::parseList($text)['items'] as $item) {
            $out[] = self::valueOf($item);
        }

        return $out;
    }

    /** @return list<array> */
    private static function plainItems(array $list): array
    {
        return array_map(fn ($item) => self::valueOf($item), $list['items']);
    }

    /** "x = 2" is 2; a bare expression is itself; anything else cannot be a list item. */
    private static function valueOf(array $item): array
    {
        if ($item['signs'] === []) {
            return $item['sides'][0];
        }
        if ($item['signs'] === ['='] && $item['sides'][0][0] === 'var') {
            return $item['sides'][1];
        }
        throw new MathParseError('Write each answer as a value, like x = 2.');
    }

    private static function evaluable(array $tree, array $answer): ?string
    {
        $valid = 0;
        $points = self::points($answer, [$tree]);
        foreach ($points as $vars) {
            if (is_finite(MathExpr::evaluate($tree, $vars))) {
                $valid++;
            }
        }

        return $valid >= self::MIN_VALID ? null
            : 'The answer is undefined at most test points; set a domain where it has values.';
    }

    /** Whether two trees agree at every sample point where the teacher's has a value. */
    private static function same(array $teacher, array $student, array $answer): bool
    {
        $tolerance = (float) ($answer['tolerance'] ?? 0);
        $checked = 0;
        foreach (self::points($answer, [$teacher, $student]) as $vars) {
            $a = MathExpr::evaluate($teacher, $vars);
            if (! is_finite($a)) {
                continue;
            }
            $b = MathExpr::evaluate($student, $vars);
            if (! is_finite($b) || ! self::close($a, $b, $tolerance)) {
                return false;
            }
            $checked++;
        }

        return $checked > 0;
    }

    private static function close(float $a, float $b, float $tolerance): bool
    {
        $diff = abs($a - $b);

        return $diff <= $tolerance || $diff <= 1e-7 * max(1.0, abs($a), abs($b));
    }

    /**
     * The sample points: every variable in the trees (and the answer's own
     * `vars`), drawn in the domain from a generator seeded by the answer.
     *
     * @param  list<array>  $trees
     * @return list<array<string, float>>
     */
    private static function points(array $answer, array $trees): array
    {
        $names = array_map('strval', $answer['vars'] ?? []);
        foreach ($trees as $tree) {
            $names = [...$names, ...MathExpr::variables($tree)];
        }
        $names = array_values(array_unique($names));
        sort($names);
        [$lo, $hi] = isset($answer['domain']) && is_array($answer['domain']) && count($answer['domain']) === 2
            ? [(float) $answer['domain'][0], (float) $answer['domain'][1]]
            : [-10.0, 10.0];

        $state = crc32(json_encode([$answer['value'] ?? '', $names, $lo, $hi])) ?: 1;
        $random = function () use (&$state): float {
            // xorshift32: small, fast and the same on every PHP build.
            $state ^= ($state << 13) & 0xFFFFFFFF;
            $state ^= $state >> 17;
            $state ^= ($state << 5) & 0xFFFFFFFF;
            $state &= 0xFFFFFFFF;

            return $state / 4294967296;
        };

        $out = [];
        for ($i = 0; $i < self::SAMPLES; $i++) {
            $vars = [];
            foreach ($names as $name) {
                // Never a whole number, where identities like |x| = x can coincide.
                $vars[$name] = $lo + ($hi - $lo) * (0.02 + 0.96 * $random());
            }
            $out[] = $vars;
        }

        return $out;
    }

    /** Whether the student's tree is written in the form the teacher asked for. */
    public static function hasForm(array $tree, ?string $form): bool
    {
        if ($form === null || $form === '') {
            return true;
        }
        $core = $tree;
        while ($core[0] === 'neg') {
            $core = $core[1];
        }

        return match ($form) {
            'exact' => ! MathExpr::hasDecimal($tree),
            'factored' => self::isFactored($core),
            'expanded' => ! self::hasProductOfSum($tree),
            'lowest_terms' => self::isLowestTerms($core),
            default => true,
        };
    }

    /** A product (or a power) at the top, not a sum: 3(x+2), (x-1)(x+1), (x+2)^2. */
    private static function isFactored(array $core): bool
    {
        if ($core[0] === '^') {
            return ! MathExpr::isConstant($core[1]);
        }
        if ($core[0] !== '*') {
            return MathExpr::isConstant($core) || in_array($core[0], ['var', 'fn', 'abs', 'root'], true);
        }

        return true;
    }

    private static function isSum(array $n): bool
    {
        return ($n[0] === '+' || $n[0] === '-') && ! MathExpr::isConstant($n);
    }

    /** A product, quotient's numerator or whole power of a sum with a variable in it. */
    private static function hasProductOfSum(array $n): bool
    {
        if ($n[0] === '*' && (self::isSum($n[1]) || self::isSum($n[2]))) {
            return true;
        }
        if ($n[0] === '^' && self::isSum($n[1]) && $n[2][0] === 'num' && $n[2][1] >= 2 && floor($n[2][1]) == $n[2][1]) {
            return true;
        }
        if ($n[0] === 'neg' && self::isSum($n[1])) {
            return true;
        }
        foreach (array_slice($n, 1) as $child) {
            if (is_array($child) && self::hasProductOfSum($child)) {
                return true;
            }
        }

        return false;
    }

    private static function isLowestTerms(array $core): bool
    {
        $int = fn (array $n) => $n[0] === 'num' && ! isset($n[2]) && floor($n[1]) == $n[1];
        if ($int($core)) {
            return true;
        }
        if ($core[0] !== '/') {
            return false;
        }
        $num = $core[1];
        $neg = false;
        while ($num[0] === 'neg') {
            $num = $num[1];
            $neg = ! $neg;
        }
        if (! $int($num) || ! $int($core[2])) {
            return false;
        }
        $a = (int) abs($num[1]);
        $b = (int) abs($core[2][1]);
        if ($b <= 1) {
            return false;
        }
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a === 1;
    }
}
