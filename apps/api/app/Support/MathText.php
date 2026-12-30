<?php

namespace App\Support;

/**
 * Math in author text, as the SPA draws it (`services/math.ts`): LaTeX
 * between `\(` and `\)` inline, or `\[` and `\]` on its own. Dollar signs
 * are never delimiters, because the elementary courses write money as $5.
 * Mirror the two together.
 */
final class MathText
{
    private const MATH = '/\\\\\(([\s\S]*?)\\\\\)|\\\\\[([\s\S]*?)\\\\\]/';

    public static function has(?string $text): bool
    {
        return $text !== null && preg_match(self::MATH, $text) === 1;
    }

    /**
     * Delimiters that open without closing, in the SPA's words: [] when
     * balanced. An unclosed formula is not an error to the app (it shows as
     * written), so only the seed lint and the editor report it.
     *
     * @return list<string>
     */
    public static function unclosed(?string $text): array
    {
        $rest = (string) preg_replace(self::MATH, '', (string) $text);
        $problems = [];
        foreach (['\\(' => 'A \\( has no matching \\).', '\\)' => 'A \\) has no matching \\(.', '\\[' => 'A \\[ has no matching \\].', '\\]' => 'A \\] has no matching \\[.'] as $mark => $message) {
            if (str_contains($rest, $mark)) {
                $problems[] = $message;
            }
        }

        return $problems;
    }

    /** The formulas' LaTeX, for checks on what is inside them. @return list<string> */
    public static function formulas(?string $text): array
    {
        preg_match_all(self::MATH, (string) $text, $m, PREG_SET_ORDER);

        return array_map(fn (array $x) => trim(($x[2] ?? '') !== '' ? $x[2] : $x[1]), $m);
    }
}
