<?php

namespace App\Support\Math;

/**
 * Graph questions: the student plots on a coordinate grid or a number line
 * drawn by the SPA's own SVG (`graph-input`), and the answer is compared as
 * numbers, never as a picture.
 *
 * The question's `graph` setting (sent to students) is
 * `{kind, x: [min, max], y?: [min, max], step?}`; every plotted value is a
 * multiple of `step` (default 1) inside the window. The answer (kept from
 * students) has the shape a right response has:
 *
 * - `points`: `[[x, y], ...]`, 1 to 10 points, in any order.
 * - `line`: `[[x, y], [x, y]]`, two points on the line; any two different
 *   points on the same line are right.
 * - `number_line`: `[{from, to, from_closed, to_closed}, ...]`, 1 to 5
 *   marks; `from`/`to` null run off the end (an arrow), and a single
 *   point is `from = to`, both closed. Marks compare in any order.
 */
final class Graph
{
    public const KINDS = ['points', 'line', 'number_line'];

    public const POINTS_MAX = 10;

    public const MARKS_MAX = 5;

    /** Grid lines per axis, so a window stays readable on a phone. */
    public const LINES_MAX = 40;

    private const EPS = 1e-9;

    /** Null when the setting is usable, else why not. */
    public static function configError(mixed $graph): ?string
    {
        if (! is_array($graph) || ! in_array($graph['kind'] ?? null, self::KINDS, true)) {
            return 'A graph needs a kind: points, line or number_line.';
        }
        $plane = $graph['kind'] !== 'number_line';
        $allowed = $plane ? ['kind', 'x', 'y', 'step'] : ['kind', 'x', 'step'];
        if (array_diff(array_keys($graph), $allowed) !== []) {
            return $plane ? 'A grid holds only kind, x, y and step.' : 'A number line holds only kind, x and step.';
        }
        $step = $graph['step'] ?? 1;
        if (! self::isNumber($step) || $step <= 0) {
            return 'The step must be a positive number.';
        }
        foreach ($plane ? ['x', 'y'] : ['x'] as $axis) {
            $range = $graph[$axis] ?? null;
            if (! is_array($range) || ! array_is_list($range) || count($range) !== 2
                || ! self::isNumber($range[0]) || ! self::isNumber($range[1]) || $range[0] >= $range[1]) {
                return "The {$axis} range must be [min, max] with min below max.";
            }
            if (! self::onStep($range[0], $step) || ! self::onStep($range[1], $step)) {
                return "The {$axis} range must start and end on a multiple of the step.";
            }
            if (($range[1] - $range[0]) / $step > self::LINES_MAX) {
                return 'At most '.self::LINES_MAX.' steps fit across an axis; use a bigger step.';
            }
        }

        return null;
    }

    /** Null when `$answer` is a right response the window can show, else why not. */
    public static function answerError(array $graph, mixed $answer): ?string
    {
        if ($error = self::responseError($graph, $answer)) {
            return $error;
        }

        return match ($graph['kind']) {
            'points' => count($answer) >= 1 && count(self::distinct($answer)) === count($answer)
                ? null : 'The answer must be 1 to '.self::POINTS_MAX.' different points.',
            'line' => count($answer) === 2 && ! self::same($answer[0], $answer[1])
                ? null : 'A line answer is two different points on it.',
            'number_line' => count($answer) >= 1 ? null : 'The answer must be at least one mark.',
        };
    }

    /** Null when `$response` has the kind's shape inside the window. */
    public static function responseError(array $graph, mixed $response): ?string
    {
        if (! is_array($response) || ! array_is_list($response)) {
            return 'A graph answer must be a list.';
        }
        $step = $graph['step'] ?? 1;
        $inX = fn ($v) => self::isNumber($v) && $v >= $graph['x'][0] - self::EPS && $v <= $graph['x'][1] + self::EPS && self::onStep($v, $step);

        if ($graph['kind'] === 'number_line') {
            if (count($response) > self::MARKS_MAX) {
                return 'At most '.self::MARKS_MAX.' marks.';
            }
            foreach ($response as $m) {
                if (! is_array($m) || array_diff(array_keys($m), ['from', 'to', 'from_closed', 'to_closed']) !== []
                    || ! array_key_exists('from', $m) || ! array_key_exists('to', $m)
                    || ! is_bool($m['from_closed'] ?? null) || ! is_bool($m['to_closed'] ?? null)) {
                    return 'Each mark is {from, to, from_closed, to_closed}.';
                }
                if (($m['from'] !== null && ! $inX($m['from'])) || ($m['to'] !== null && ! $inX($m['to']))) {
                    return 'Each mark must sit on the number line, on a multiple of the step.';
                }
                if ($m['from'] === null && $m['to'] === null) {
                    return 'A mark needs at least one end on the line.';
                }
                if (($m['from'] === null && $m['from_closed']) || ($m['to'] === null && $m['to_closed'])) {
                    return 'An end that runs off the line cannot be closed.';
                }
                if ($m['from'] !== null && $m['to'] !== null) {
                    if ($m['from'] > $m['to'] + self::EPS) {
                        return 'A mark must run from left to right.';
                    }
                    if (abs($m['from'] - $m['to']) < self::EPS && ! ($m['from_closed'] && $m['to_closed'])) {
                        return 'A single point must be a closed dot.';
                    }
                }
            }

            return null;
        }

        $max = $graph['kind'] === 'line' ? 2 : self::POINTS_MAX;
        if (count($response) > $max) {
            return $graph['kind'] === 'line' ? 'A line takes two points.' : 'At most '.self::POINTS_MAX.' points.';
        }
        $inY = fn ($v) => self::isNumber($v) && $v >= $graph['y'][0] - self::EPS && $v <= $graph['y'][1] + self::EPS && self::onStep($v, $step);
        foreach ($response as $p) {
            if (! is_array($p) || ! array_is_list($p) || count($p) !== 2 || ! $inX($p[0]) || ! $inY($p[1])) {
                return 'Each point is [x, y] on the grid, on a multiple of the step.';
            }
        }

        return null;
    }

    public static function matches(array $graph, mixed $answer, mixed $response): bool
    {
        if (self::configError($graph) !== null || self::responseError($graph, $response) !== null || ! is_array($answer)) {
            return false;
        }

        return match ($graph['kind']) {
            'points' => self::sameSet($answer, $response, fn ($a, $b) => self::same($a, $b)),
            'line' => count($response) === 2 && ! self::same($response[0], $response[1])
                && self::onLine($answer, $response[0]) && self::onLine($answer, $response[1]),
            'number_line' => self::sameSet($answer, $response, fn ($a, $b) => self::sameMark($a, $b)),
        };
    }

    /** "(2, 3), (4, 5)", "the line through (0, 1) and (2, 5)", or "[2, ∞)". */
    public static function format(array $graph, mixed $value): string
    {
        if (! is_array($value) || $value === []) {
            return '(nothing plotted)';
        }
        $n = fn ($v) => self::number($v);
        if (($graph['kind'] ?? null) === 'number_line') {
            return implode(' and ', array_map(function ($m) use ($n) {
                if (! is_array($m)) {
                    return '?';
                }
                if (($m['from'] ?? null) !== null && ($m['from'] ?? null) === ($m['to'] ?? null)) {
                    return '{'.$n($m['from']).'}';
                }

                return (($m['from_closed'] ?? false) ? '[' : '(').(($m['from'] ?? null) === null ? '−∞' : $n($m['from']))
                    .', '.(($m['to'] ?? null) === null ? '∞' : $n($m['to'])).(($m['to_closed'] ?? false) ? ']' : ')');
            }, $value));
        }
        $points = array_map(fn ($p) => is_array($p) && count($p) === 2 ? '('.$n($p[0]).', '.$n($p[1]).')' : '?', $value);

        return ($graph['kind'] ?? null) === 'line' && count($points) === 2
            ? "the line through {$points[0]} and {$points[1]}"
            : implode(', ', $points);
    }

    private static function number(mixed $v): string
    {
        $s = rtrim(rtrim(number_format((float) $v, 6, '.', ''), '0'), '.');

        return str_starts_with($s, '-') ? '−'.substr($s, 1) : $s;
    }

    private static function isNumber(mixed $v): bool
    {
        return (is_int($v) || is_float($v)) && is_finite((float) $v);
    }

    private static function onStep(float|int $v, float|int $step): bool
    {
        $k = $v / $step;

        return abs($k - round($k)) < 1e-6;
    }

    private static function same(array $a, array $b): bool
    {
        return abs($a[0] - $b[0]) < self::EPS && abs($a[1] - $b[1]) < self::EPS;
    }

    /** Whether `$p` is on the line through the key's two points. */
    private static function onLine(array $key, array $p): bool
    {
        [$a, $b] = $key;
        $cross = ($b[0] - $a[0]) * ($p[1] - $a[1]) - ($b[1] - $a[1]) * ($p[0] - $a[0]);

        return abs($cross) < 1e-7 * max(1, abs($b[0] - $a[0]) + abs($b[1] - $a[1]));
    }

    private static function sameMark(mixed $a, mixed $b): bool
    {
        if (! is_array($a) || ! is_array($b)) {
            return false;
        }
        $end = fn ($x, $y) => ($x === null && $y === null) || ($x !== null && $y !== null && abs($x - $y) < self::EPS);

        return $end($a['from'] ?? null, $b['from'] ?? null) && $end($a['to'] ?? null, $b['to'] ?? null)
            && (bool) ($a['from_closed'] ?? false) === (bool) ($b['from_closed'] ?? false)
            && (bool) ($a['to_closed'] ?? false) === (bool) ($b['to_closed'] ?? false);
    }

    /** Each of `$a` matched to a different one of `$b`, none left over. */
    private static function sameSet(array $a, array $b, callable $eq): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $x) {
            $hit = null;
            foreach ($b as $i => $y) {
                if ($eq($x, $y)) {
                    $hit = $i;
                    break;
                }
            }
            if ($hit === null) {
                return false;
            }
            unset($b[$hit]);
        }

        return true;
    }

    private static function distinct(array $points): array
    {
        $out = [];
        foreach ($points as $p) {
            if (! array_filter($out, fn ($q) => self::same($p, $q))) {
                $out[] = $p;
            }
        }

        return $out;
    }
}
