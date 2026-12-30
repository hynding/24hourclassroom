<?php

use App\Support\Math\Params;
use App\Support\QuestionRules;

$params = ['vars' => ['a' => ['min' => 2, 'max' => 9], 'b' => ['min' => -5, 'max' => 5]], 'let' => ['c' => 'a*b'], 'when' => ['b != 0', 'a != b']];

test('a draw is the same for the same seed, differs across seeds, and keeps its conditions', function () use ($params) {
    $first = Params::draw($params, 'attempt-1-q2');
    expect(Params::draw($params, 'attempt-1-q2'))->toBe($first);

    $seen = [];
    for ($i = 0; $i < 200; $i++) {
        $v = Params::draw($params, "s-{$i}");
        expect($v['b'])->not->toBe(0.0)
            ->and($v['a'])->not->toBe($v['b'])
            ->and($v['a'])->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(9)
            ->and($v['c'])->toBe($v['a'] * $v['b']);
        $seen[] = $v['a'];
    }
    expect(count(array_unique($seen)))->toBe(8); // every value in 2..9 turns up
});

test('steps and choices', function () {
    for ($i = 0; $i < 50; $i++) {
        $v = Params::draw(['vars' => ['h' => ['min' => 0.5, 'max' => 2, 'step' => 0.5], 's' => ['choices' => [1, -1]]]], "x{$i}");
        expect([0.5, 1.0, 1.5, 2.0])->toContain($v['h'])->and([1.0, -1.0])->toContain($v['s']);
    }
});

test('fill writes values, signed terms and keeps LaTeX braces', function () {
    $v = ['a' => 3.0, 'b' => -2.0, 'h' => 1.5];
    expect(Params::fill('Solve {a}x {+b} = 0.', $v))->toBe('Solve 3x - 2 = 0.')
        ->and(Params::fill('\(\frac{a}{h} + x^{a} + \sqrt{a}\)', $v))->toBe('\(\frac{3}{1.5} + x^{3} + \sqrt{3}\)')
        ->and(Params::fill('{z} and {b}', $v))->toBe('{z} and -2')
        ->and(Params::fill('{+a}', $v))->toBe('+ 3');
});

test('a numeric formula, an expression key and blanks are drawn with the values', function () {
    $v = ['a' => 3.0, 'b' => -2.0];
    expect(Params::fillFields(['type' => 'numeric', 'answer' => ['value' => 'a*b + 1', 'tolerance' => 0]], $v)['answer']['value'])->toBe(-5.0)
        ->and(Params::fillFields(['type' => 'expression', 'answer' => ['kind' => 'expression', 'value' => '{a}x {+b}']], $v)['answer']['value'])->toBe('3x - 2')
        ->and(Params::fillFields(['type' => 'fill_blank', 'answer' => ['{a}', 'three']], $v)['answer'])->toBe(['3', 'three']);
});

test('bad params are refused with a reason', function (array $p, string $needle) {
    expect(Params::error($p))->toContain($needle);
})->with([
    'no vars' => [['vars' => []], '1 to 10'],
    'long name' => [['vars' => ['ab' => ['min' => 0, 'max' => 3]]], 'one letter'],
    'e' => [['vars' => ['e' => ['min' => 0, 'max' => 3]]], 'one letter'],
    'reversed' => [['vars' => ['a' => ['min' => 5, 'max' => 3]]], 'lowest first'],
    'zero step' => [['vars' => ['a' => ['min' => 0, 'max' => 3, 'step' => 0]]], 'step above 0'],
    'empty choices' => [['vars' => ['a' => ['choices' => []]]], 'to choose from'],
    'unknown in let' => [['vars' => ['a' => ['min' => 0, 'max' => 3]], 'let' => ['c' => 'a*z']], 'not defined'],
    'no sign' => [['vars' => ['a' => ['min' => 0, 'max' => 3]], 'when' => ['a']], 'exactly one'],
    'impossible' => [['vars' => ['a' => ['min' => 1, 'max' => 1]], 'when' => ['a > 1']], 'too hard'],
    'extra key' => [['vars' => ['a' => ['min' => 0, 'max' => 3]], 'x' => 1], 'only vars'],
]);

test('the save rules check a randomized question as drawn', function () use ($params) {
    $q = fn (array $over) => [...['type' => 'numeric', 'prompt' => 'What is {a} times {b}?', 'answer' => ['value' => 'a*b', 'tolerance' => 0], 'params' => $params], ...$over];

    expect(QuestionRules::shapeError($q([])))->toBeNull()
        ->and(QuestionRules::shapeError($q(['answer' => ['value' => 'a*z', 'tolerance' => 0]])))->toContain('not defined')
        // A formula needs params; without them the value must be a number.
        ->and(QuestionRules::shapeError($q(['params' => null])))->not->toBeNull()
        ->and(QuestionRules::shapeError(['type' => 'expression', 'prompt' => 'Expand', 'answer' => ['kind' => 'expression', 'value' => '({a}x {+b})^2'], 'params' => $params]))->toBeNull();
});

test('format', function () {
    expect(Params::format(3.0))->toBe('3')->and(Params::format(-0.0))->toBe('0')
        ->and(Params::format(1.25))->toBe('1.25')->and(Params::format(1 / 3))->toBe('0.3333333333');
});
