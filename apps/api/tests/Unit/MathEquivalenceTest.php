<?php

use App\Services\AttemptGrader;
use App\Support\Math\Equivalence;
use App\Support\Math\MathExpr;
use App\Support\Math\MathParseError;
use App\Support\QuestionRules;

dataset('equivalent', [
    'expanded vs factored' => [['kind' => 'expression', 'value' => '2x+6'], '2(x+3)'],
    'reordered' => [['kind' => 'expression', 'value' => '2x+6'], '6+2*x'],
    'keyboard fraction' => [['kind' => 'expression', 'value' => '(x^2-9)/(x+3)'], 'x-3'],
    'pi' => [['kind' => 'expression', 'value' => '3pi/4'], '(3pi)/(4)'],
    'unicode root' => [['kind' => 'expression', 'value' => 'sqrt(8)'], '2√2'],
    'thousands comma' => [['kind' => 'expression', 'value' => '1000'], '1,000'],
    'identity' => [['kind' => 'expression', 'value' => 'sin(x)^2+cos(x)^2'], '1'],
    'double angle' => [['kind' => 'expression', 'value' => '2sin x cos x'], 'sin(2x)'],
    'abs' => [['kind' => 'expression', 'value' => '|x-1|'], 'abs(x-1)'],
    'exponent rules' => [['kind' => 'expression', 'value' => 'e^(2x)'], '(e^x)^2'],
    'log base' => [['kind' => 'expression', 'value' => 'log_2(8)'], '3'],
    'change of base' => [['kind' => 'expression', 'value' => 'log _2x', 'domain' => [1, 10]], 'ln(x)/ln(2)'],
    'cube root' => [['kind' => 'expression', 'value' => 'root(3)(x)'], 'x^(1/3)'],
    'two variables' => [['kind' => 'expression', 'value' => 'xy'], 'y*x'],
    'negative power' => [['kind' => 'expression', 'value' => 'x^-1'], '1/x'],
    'tolerance' => [['kind' => 'expression', 'value' => '3pi/4', 'tolerance' => 0.001], '2.356'],
    'keyboard object' => [['kind' => 'expression', 'value' => '2x+6'], ['ascii' => '2(x+3)', 'latex' => '2(x+3)']],
    'equation rearranged' => [['kind' => 'equation', 'value' => 'y=2x+1'], '2x-y=-1'],
    'equation moved term' => [['kind' => 'equation', 'value' => 'y=2x+1'], 'y-1=2x'],
    'point' => [['kind' => 'point', 'value' => '(2,-5)'], '(2, -5)'],
    'solutions in any order' => [['kind' => 'list', 'value' => 'x=2 or x=-3'], '-3, 2'],
    'solutions written as equations' => [['kind' => 'list', 'value' => 'x=2 or x=-3'], 'x = -3 or x = 2'],
    'no solution' => [['kind' => 'list', 'value' => 'none'], 'no solution'],
    'factored form' => [['kind' => 'expression', 'value' => 'x^2-9', 'form' => 'factored'], '(x-3)(x+3)'],
    'expanded form' => [['kind' => 'expression', 'value' => '(x+1)^2', 'form' => 'expanded'], 'x^2+2x+1'],
    'lowest terms' => [['kind' => 'expression', 'value' => '6/8', 'form' => 'lowest_terms'], '3/4'],
]);

dataset('not equivalent', [
    'off by one' => [['kind' => 'expression', 'value' => '2x+6'], '2x+5'],
    'a decimal for pi without tolerance' => [['kind' => 'expression', 'value' => '3pi/4'], '2.356'],
    'exact form refuses decimals' => [['kind' => 'expression', 'value' => '3pi/4', 'form' => 'exact'], '2.35619449019'],
    'not factored' => [['kind' => 'expression', 'value' => 'x^2-9', 'form' => 'factored'], 'x^2-9'],
    'not expanded' => [['kind' => 'expression', 'value' => '(x+1)^2', 'form' => 'expanded'], '(x+1)^2'],
    'not lowest terms' => [['kind' => 'expression', 'value' => '6/8', 'form' => 'lowest_terms'], '6/8'],
    'abs dropped' => [['kind' => 'expression', 'value' => '|x-1|'], 'x-1'],
    'wrong variable' => [['kind' => 'expression', 'value' => 'x'], 'y'],
    'different line' => [['kind' => 'equation', 'value' => 'y=2x+1'], 'y=2x'],
    'an expression for an equation' => [['kind' => 'equation', 'value' => 'y=2x+1'], '2x+1'],
    'swapped point' => [['kind' => 'point', 'value' => '(2,-5)'], '(-5, 2)'],
    'missing solution' => [['kind' => 'list', 'value' => 'x=2 or x=-3'], '2'],
    'extra solution' => [['kind' => 'list', 'value' => 'x=2'], '2, 2'],
    'a value for none' => [['kind' => 'list', 'value' => 'none'], '2'],
    'unfinished' => [['kind' => 'expression', 'value' => '2x+6'], 'x+'],
    'empty' => [['kind' => 'expression', 'value' => '2x+6'], ''],
    'not text' => [['kind' => 'expression', 'value' => '2x+6'], 7],
    'too long' => [['kind' => 'expression', 'value' => '1'], str_repeat('1+', 300).'1'],
]);

it('accepts an equivalent answer', function (array $answer, mixed $response) {
    expect(Equivalence::matches($answer, $response))->toBeTrue();
})->with('equivalent');

it('refuses an answer that is not equivalent', function (array $answer, mixed $response) {
    expect(Equivalence::matches($answer, $response))->toBeFalse();
})->with('not equivalent');

it('parses without eval and refuses what it cannot read', function () {
    expect(MathExpr::parse('2x'))->toBe(['*', ['num', 2.0], ['var', 'x']]);
    foreach (['2+', '(x', 'x)', 'system("ls")', '$x', '2 @ 3'] as $bad) {
        expect(fn () => MathExpr::parse($bad))->toThrow(MathParseError::class);
    }
});

it('treats a negative base under an odd root as real and an even root as undefined', function () {
    expect(MathExpr::evaluate(MathExpr::parse('root(3)(-8)'), []))->toBe(-2.0)
        ->and(is_nan(MathExpr::evaluate(MathExpr::parse('sqrt(-4)'), [])))->toBeTrue()
        ->and(is_nan(MathExpr::evaluate(MathExpr::parse('1/0'), [])))->toBeTrue();
});

it('validates the teacher answer, including where it can be evaluated', function () {
    expect(QuestionRules::expressionError(['kind' => 'expression', 'value' => '2x+6']))->toBeNull()
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => 'sqrt(x-20)']))->toContain('domain')
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => 'sqrt(x-20)', 'domain' => [20, 30]]))->toBeNull()
        ->and(QuestionRules::expressionError(['kind' => 'equation', 'value' => 'y+1']))->toContain('one = sign')
        ->and(QuestionRules::expressionError(['kind' => 'point', 'value' => '2']))->toContain('(2, -5)')
        ->and(QuestionRules::expressionError(['kind' => 'curve', 'value' => 'x']))->toContain('kind')
        ->and(QuestionRules::expressionError(['kind' => 'equation', 'value' => 'y=x', 'form' => 'factored']))->toContain('expression answers only')
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => 'x', 'vars' => ['e']]))->toContain('not e')
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => 'x', 'domain' => [5, 1]]))->toContain('low below high')
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => 'x', 'extra' => 1]))->toContain('{kind, value}')
        ->and(QuestionRules::expressionError(['kind' => 'expression', 'value' => '2x+']))->toContain('could not be read');
});

it('reads typed numbers for numeric questions: fractions, mixed numbers and commas', function () {
    expect(AttemptGrader::numberFrom('3/4'))->toBe(0.75)
        ->and(AttemptGrader::numberFrom('2 1/2'))->toBe(2.5)
        ->and(AttemptGrader::numberFrom('-2 1/2'))->toBe(-2.5)
        ->and(AttemptGrader::numberFrom('1,000'))->toBe(1000.0)
        ->and(AttemptGrader::numberFrom('12'))->toBe(12.0)
        ->and(AttemptGrader::numberFrom(7))->toBe(7.0)
        ->and(AttemptGrader::numberFrom('x+1'))->toBeNull()
        ->and(AttemptGrader::numberFrom('1/0'))->toBeNull()
        ->and(AttemptGrader::numberFrom('abc'))->toBeNull()
        ->and(AttemptGrader::numberFrom(['ascii' => '1']))->toBeNull();
});
