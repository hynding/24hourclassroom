<?php

use App\Support\MathText;

// Mirrors apps/web/src/services/math.spec.ts: the two must agree on what is math.

it('finds \( \) and \[ \] math but never dollar signs', function () {
    expect(MathText::has('Solve \(x^2 = 9\).'))->toBeTrue()
        ->and(MathText::has('\[\frac{1}{2}\]'))->toBeTrue()
        ->and(MathText::has('It costs $3 and $4.'))->toBeFalse()
        ->and(MathText::has('A lone \( stays text'))->toBeFalse()
        ->and(MathText::has(null))->toBeFalse();
});

it('reports unclosed delimiters in the SPA\'s words', function () {
    expect(MathText::unclosed('\(x\) and \[y\]'))->toBe([])
        ->and(MathText::unclosed('\(x'))->toBe(['A \( has no matching \).'])
        ->and(MathText::unclosed('y\]'))->toBe(['A \] has no matching \[.']);
});

it('lists the formulas', function () {
    expect(MathText::formulas('If \( x = 2 \), then \[x^2\]'))->toBe(['x = 2', 'x^2']);
});
