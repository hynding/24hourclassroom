<?php

namespace App\Support\Math;

/**
 * A small, safe parser and evaluator for the math students type: the plain
 * "ASCII math" the SPA's math keyboard sends (`(x^2-9)/(x+3)`, `sqrt(x)`,
 * `2pi r`, `|x-1|`) and what a person types by hand (`2x + 6`, `x²`, `3·4`).
 * Never `eval`: text becomes tokens, tokens become a tree of arrays, and the
 * tree is walked with plain arithmetic.
 *
 * Supported: numbers (with thousands commas where `$thousands` is on),
 * + - * / ^ (and ** × · ÷ −), implied multiplication (2x, 2(x+1), x y,
 * (x+1)(x-1)), parentheses and brackets, |absolute value|, sqrt(x),
 * root(n)(x), sin cos tan sec csc cot, arcsin arccos arctan (and asin acos
 * atan), ln, log (base 10, or log_b), exp, abs, the constants pi (π) and e,
 * and single-letter variables plus theta, alpha, beta, phi. `e` is always
 * Euler's number, never a variable.
 *
 * Trees: ['num', float] | ['var', name] | ['neg', a] | [op, a, b] for
 * + - * / ^ | ['fn', name, a] | ['root', n, a] | ['log', base, a] |
 * ['abs', a]. A parse failure is a MathParseError with a message for
 * people.
 */
final class MathExpr
{
    public const MAX_LENGTH = 500;

    /** Function names, longest first so `arcsin` wins over `sin`. */
    private const FUNCTIONS = ['arcsin', 'arccos', 'arctan', 'asin', 'acos', 'atan', 'sqrt', 'root', 'sin', 'cos', 'tan', 'sec', 'csc', 'cot', 'exp', 'abs', 'log', 'ln'];

    private const CONSTANTS = ['pi' => M_PI, 'e' => M_E];

    /** Multi-letter variable names. Every other variable is one letter. */
    private const GREEK = ['theta', 'alpha', 'beta', 'phi'];

    private const RELATIONS = ['<=', '>=', '!=', '=', '<', '>'];

    /** @var list<array{0: string, 1: string}> */
    private array $tokens = [];

    private int $at = 0;

    private int $absDepth = 0;

    private function __construct(string $text, bool $thousands)
    {
        $this->tokens = self::tokenize($text, $thousands);
    }

    /** One expression, no relation sign and no top-level comma. */
    public static function parse(string $text, bool $thousands = true): array
    {
        $p = new self($text, $thousands);
        $tree = $p->expression();
        $p->expectEnd();

        return $tree;
    }

    /**
     * Expressions joined by relation signs: `y = 2x + 1` is
     * [['var','y'], '=', [...]]. A bare expression is a one-item chain.
     *
     * @return array{sides: list<array>, signs: list<string>}
     */
    public static function parseRelation(string $text): array
    {
        $p = new self($text, true);
        $sides = [$p->expression()];
        $signs = [];
        while ($p->peekIs('rel')) {
            $signs[] = $p->next()[1];
            $sides[] = $p->expression();
        }
        $p->expectEnd();

        return ['sides' => $sides, 'signs' => $signs];
    }

    /**
     * Top-level items split at commas, semicolons and the words "or"/"and",
     * each one a relation chain. An outer pair of parentheses around the
     * whole list is kept on `$wrapped`, so `(2, -5)` is a point.
     *
     * @return array{items: list<array{sides: list<array>, signs: list<string>}>, wrapped: bool}
     */
    public static function parseList(string $text): array
    {
        $text = trim($text);
        $wrapped = false;
        $inner = $text;
        if (preg_match('/^[(\[](.*)[)\]]$/s', $text, $m) && self::splitTop($m[1]) !== [$m[1]]) {
            $wrapped = true;
            $inner = $m[1];
        }
        $items = [];
        foreach (self::splitTop($inner) as $piece) {
            if (trim($piece) === '') {
                throw new MathParseError('An item in the list is empty.');
            }
            $p = new self($piece, false);
            $sides = [$p->expression()];
            $signs = [];
            while ($p->peekIs('rel')) {
                $signs[] = $p->next()[1];
                $sides[] = $p->expression();
            }
            $p->expectEnd();
            $items[] = ['sides' => $sides, 'signs' => $signs];
        }

        return ['items' => $items, 'wrapped' => $wrapped];
    }

    /** Pieces of `$text` at top-level `,` `;` " or " " and ". @return list<string> */
    public static function splitTop(string $text): array
    {
        $out = [];
        $depth = 0;
        $abs = false;
        $current = '';
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($ch === '(' || $ch === '[' || $ch === '{') {
                $depth++;
            } elseif ($ch === ')' || $ch === ']' || $ch === '}') {
                $depth--;
            } elseif ($ch === '|') {
                $abs = ! $abs;
            }
            if ($depth === 0 && ! $abs) {
                if ($ch === ',' || $ch === ';') {
                    $out[] = $current;
                    $current = '';

                    continue;
                }
                if (preg_match('/^\s+(or|and)\s+/i', substr($text, $i), $m)) {
                    $out[] = $current;
                    $current = '';
                    $i += strlen($m[0]) - 1;

                    continue;
                }
            }
            $current .= $ch;
        }
        $out[] = $current;

        return $out;
    }

    // --- tokens --------------------------------------------------------------

    /** @return list<array{0: string, 1: string}> */
    private static function tokenize(string $text, bool $thousands): array
    {
        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw new MathParseError('That answer is too long.');
        }
        $text = strtr($text, [
            '×' => '*', '·' => '*', '⋅' => '*', '∙' => '*', '÷' => '/', '−' => '-', '–' => '-',
            '√' => 'sqrt', 'π' => 'pi', 'θ' => 'theta', 'α' => 'alpha', 'β' => 'beta', 'φ' => 'phi', 'ϕ' => 'phi',
            '≤' => '<=', '≥' => '>=', '≠' => '!=', '²' => '^2', '³' => '^3', '**' => '^', '-:' => '/',
            '\\' => ' ', '{' => '(', '}' => ')', '[' => '(', ']' => ')', '==' => '=', '=<' => '<=', '=>' => '>=',
        ]);
        if ($thousands) {
            // 1,000 and 12,345,678 are numbers; (1,2) is not touched.
            $text = preg_replace_callback('/(?<![\d.])\d{1,3}(?:,\d{3})+(?![\d.,])/', fn ($m) => str_replace(',', '', $m[0]), $text);
        }

        $tokens = [];
        $len = strlen($text);
        $i = 0;
        while ($i < $len) {
            $ch = $text[$i];
            if (ctype_space($ch)) {
                $i++;

                continue;
            }
            if (preg_match('/\G(?:\d+(?:\.\d+)?|\.\d+)/', $text, $m, 0, $i)) {
                $tokens[] = ['num', $m[0]];
                $i += strlen($m[0]);

                continue;
            }
            if (ctype_alpha($ch)) {
                preg_match('/\G[a-zA-Z]+/', $text, $m, 0, $i);
                foreach (self::words($m[0]) as $word) {
                    $tokens[] = $word;
                }
                $i += strlen($m[0]);

                continue;
            }
            foreach (self::RELATIONS as $rel) {
                if (substr($text, $i, strlen($rel)) === $rel) {
                    $tokens[] = ['rel', $rel === '!=' ? '≠' : $rel];
                    $i += strlen($rel);

                    continue 2;
                }
            }
            if (str_contains('+-*/^()|_', $ch)) {
                $tokens[] = ['op', $ch];
                $i++;

                continue;
            }
            throw new MathParseError(ctype_print($ch) ? "\"{$ch}\" is not something the answer box understands." : "The answer has a symbol the answer box does not understand.");
        }

        return $tokens;
    }

    /** A run of letters as function names, constants and one-letter variables. @return list<array{0: string, 1: string}> */
    private static function words(string $run): array
    {
        $out = [];
        $lower = strtolower($run);
        $i = 0;
        $n = strlen($run);
        while ($i < $n) {
            foreach (self::FUNCTIONS as $f) {
                if (substr($lower, $i, strlen($f)) === $f) {
                    $out[] = ['fn', $f];
                    $i += strlen($f);

                    continue 2;
                }
            }
            foreach (self::GREEK as $g) {
                if (substr($lower, $i, strlen($g)) === $g) {
                    $out[] = ['var', $g];
                    $i += strlen($g);

                    continue 2;
                }
            }
            if (substr($lower, $i, 2) === 'pi') {
                $out[] = ['const', 'pi'];
                $i += 2;

                continue;
            }
            if ($run[$i] === 'e') {
                $out[] = ['const', 'e'];
                $i++;

                continue;
            }
            $out[] = ['var', $run[$i]];
            $i++;
        }

        return $out;
    }

    // --- grammar -------------------------------------------------------------

    private function peek(): ?array
    {
        return $this->tokens[$this->at] ?? null;
    }

    private function peekIs(string $kind, ?string $value = null): bool
    {
        $t = $this->peek();

        return $t !== null && $t[0] === $kind && ($value === null || $t[1] === $value);
    }

    private function next(): array
    {
        $t = $this->peek();
        if ($t === null) {
            throw new MathParseError('The answer stops too soon.');
        }
        $this->at++;

        return $t;
    }

    private function expect(string $kind, string $value, string $message): void
    {
        if (! $this->peekIs($kind, $value)) {
            throw new MathParseError($message);
        }
        $this->at++;
    }

    private function expectEnd(): void
    {
        if ($this->peek() !== null) {
            $t = $this->peek();
            throw new MathParseError($t[1] === ')' ? 'There is a ) without a matching (.' : "Unexpected \"{$t[1]}\".");
        }
    }

    private function expression(): array
    {
        $left = $this->term();
        while ($this->peekIs('op', '+') || $this->peekIs('op', '-')) {
            $op = $this->next()[1];
            $left = [$op, $left, $this->term()];
        }

        return $left;
    }

    private function term(): array
    {
        $left = $this->unary();
        while (true) {
            if ($this->peekIs('op', '*') || $this->peekIs('op', '/')) {
                $op = $this->next()[1];
                $left = [$op, $left, $this->unary()];
            } elseif ($this->startsFactor()) {
                $left = ['*', $left, $this->power()];
            } else {
                return $left;
            }
        }
    }

    /** Whether the next token can begin a factor multiplied by juxtaposition. */
    private function startsFactor(): bool
    {
        $t = $this->peek();
        if ($t === null) {
            return false;
        }

        return in_array($t[0], ['num', 'var', 'const', 'fn'], true)
            || ($t[0] === 'op' && $t[1] === '(')
            || ($t[0] === 'op' && $t[1] === '|' && $this->absDepth === 0);
    }

    private function unary(): array
    {
        if ($this->peekIs('op', '-')) {
            $this->next();

            return ['neg', $this->unary()];
        }
        if ($this->peekIs('op', '+')) {
            $this->next();

            return $this->unary();
        }

        return $this->power();
    }

    private function power(): array
    {
        $base = $this->primary();
        if ($this->peekIs('op', '^')) {
            $this->next();

            return ['^', $base, $this->unary()];
        }

        return $base;
    }

    private function primary(): array
    {
        $t = $this->next();
        switch ($t[0]) {
            case 'num':
                return ['num', (float) $t[1]];
            case 'var':
                return ['var', $t[1]];
            case 'const':
                return ['num', self::CONSTANTS[$t[1]], $t[1]];
            case 'fn':
                return $this->function($t[1]);
            case 'op':
                if ($t[1] === '(') {
                    $inner = $this->expression();
                    $this->expect('op', ')', 'A ( is missing its ).');

                    return $inner;
                }
                if ($t[1] === '|') {
                    $this->absDepth++;
                    $inner = $this->expression();
                    $this->absDepth--;
                    $this->expect('op', '|', 'An absolute value | is missing its closing |.');

                    return ['abs', $inner];
                }
        }
        throw new MathParseError($t[1] === ')' ? 'There is a ) without a matching (.' : "Unexpected \"{$t[1]}\".");
    }

    private function function(string $name): array
    {
        if ($name === 'root') {
            // root(n)(x): MathLive's spelling of an nth root.
            $this->expect('op', '(', 'Write a root as root(3)(x).');
            $n = $this->expression();
            $this->expect('op', ')', 'Write a root as root(3)(x).');

            return $this->raised(['root', $n, $this->argument()]);
        }
        if ($name === 'log' && $this->peekIs('op', '_')) {
            $this->next();
            $base = $this->primary();

            return $this->raised(['log', $base, $this->argument()]);
        }
        // sin^2(x) is (sin x)^2.
        $power = null;
        if ($this->peekIs('op', '^') && in_array($name, ['sin', 'cos', 'tan', 'sec', 'csc', 'cot'], true)) {
            $this->next();
            $power = $this->primary();
        }
        $arg = $this->argument();
        $node = match ($name) {
            'sqrt' => ['root', ['num', 2.0], $arg],
            'abs' => ['abs', $arg],
            'log' => ['log', ['num', 10.0], $arg],
            'asin' => ['fn', 'arcsin', $arg],
            'acos' => ['fn', 'arccos', $arg],
            'atan' => ['fn', 'arctan', $arg],
            default => ['fn', $name, $arg],
        };

        return $power === null ? $this->raised($node) : ['^', $node, $power];
    }

    /** f(x)^2: a power written after a function's parentheses raises the function. */
    private function raised(array $node): array
    {
        if ($this->peekIs('op', '^')) {
            $this->next();

            return ['^', $node, $this->unary()];
        }

        return $node;
    }

    /** A function's argument: a parenthesised expression, or `sin 2x` style the product that follows. */
    private function argument(): array
    {
        if ($this->peekIs('op', '(')) {
            // sin(x)^2 is (sin x)^2: the power is left for the caller.
            return $this->primary();
        }
        if (! $this->startsFactor()) {
            throw new MathParseError('A function is missing what it applies to.');
        }
        $arg = $this->power();
        while ($this->startsFactor() && ! $this->peekIs('fn')) {
            $arg = ['*', $arg, $this->power()];
        }

        return $arg;
    }

    // --- walking trees -------------------------------------------------------

    /** @param array<string, float> $vars */
    public static function evaluate(array $node, array $vars): float
    {
        switch ($node[0]) {
            case 'num':
                return $node[1];
            case 'var':
                return $vars[$node[1]] ?? NAN;
            case 'neg':
                return -self::evaluate($node[1], $vars);
            case '+':
                return self::evaluate($node[1], $vars) + self::evaluate($node[2], $vars);
            case '-':
                return self::evaluate($node[1], $vars) - self::evaluate($node[2], $vars);
            case '*':
                return self::evaluate($node[1], $vars) * self::evaluate($node[2], $vars);
            case '/':
                $d = self::evaluate($node[2], $vars);

                return $d == 0.0 ? NAN : self::evaluate($node[1], $vars) / $d;
            case '^':
                return self::pow(self::evaluate($node[1], $vars), self::evaluate($node[2], $vars));
            case 'abs':
                return abs(self::evaluate($node[1], $vars));
            case 'root':
                return self::root(self::evaluate($node[1], $vars), self::evaluate($node[2], $vars));
            case 'log':
                $b = self::evaluate($node[1], $vars);
                $x = self::evaluate($node[2], $vars);

                return ($x <= 0 || $b <= 0 || $b == 1.0) ? NAN : log($x) / log($b);
            case 'fn':
                $x = self::evaluate($node[2], $vars);

                return match ($node[1]) {
                    'sin' => sin($x),
                    'cos' => cos($x),
                    'tan' => cos($x) == 0.0 ? NAN : tan($x),
                    'sec' => cos($x) == 0.0 ? NAN : 1 / cos($x),
                    'csc' => sin($x) == 0.0 ? NAN : 1 / sin($x),
                    'cot' => sin($x) == 0.0 ? NAN : cos($x) / sin($x),
                    'arcsin' => abs($x) > 1 ? NAN : asin($x),
                    'arccos' => abs($x) > 1 ? NAN : acos($x),
                    'arctan' => atan($x),
                    'ln' => $x <= 0 ? NAN : log($x),
                    'exp' => exp($x),
                    default => NAN,
                };
        }

        return NAN;
    }

    private static function pow(float $b, float $p): float
    {
        if ($b == 0.0 && $p < 0) {
            return NAN;
        }
        if ($b < 0 && floor($p) != $p) {
            // A negative base to 1/3 is a real cube root; anything else is not real.
            $inverse = 1 / $p;
            if (abs($inverse - round($inverse)) < 1e-9 && ((int) round($inverse)) % 2 !== 0) {
                return -(abs($b) ** $p);
            }

            return NAN;
        }

        return $b ** $p;
    }

    private static function root(float $n, float $x): float
    {
        if ($n == 0.0) {
            return NAN;
        }
        if ($x < 0) {
            return (floor($n) == $n && ((int) $n) % 2 !== 0) ? -(abs($x) ** (1 / $n)) : NAN;
        }

        return $x ** (1 / $n);
    }

    /** Variable names in a tree, sorted. @return list<string> */
    public static function variables(array $node): array
    {
        $found = [];
        $walk = function (array $n) use (&$walk, &$found): void {
            if ($n[0] === 'var') {
                $found[$n[1]] = true;

                return;
            }
            foreach (array_slice($n, 1) as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($node);
        $names = array_keys($found);
        sort($names);

        return $names;
    }

    /** Whether the tree holds a written decimal (3.14), for the "exact" form. */
    public static function hasDecimal(array $node): bool
    {
        if ($node[0] === 'num') {
            return ! isset($node[2]) && floor($node[1]) != $node[1];
        }
        foreach (array_slice($node, 1) as $child) {
            if (is_array($child) && self::hasDecimal($child)) {
                return true;
            }
        }

        return false;
    }

    /** Whether the tree has no variables in it. */
    public static function isConstant(array $node): bool
    {
        return self::variables($node) === [];
    }
}
