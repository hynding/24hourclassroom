<?php

use App\Support\Math\Graph;

$plane = fn (string $kind = 'points') => ['kind' => $kind, 'x' => [-5, 5], 'y' => [-5, 5], 'step' => 1];
$line = ['kind' => 'number_line', 'x' => [-10, 10], 'step' => 1];

test('a window must be well formed and small enough to read', function () use ($plane, $line) {
    expect(Graph::configError($plane()))->toBeNull()
        ->and(Graph::configError($line))->toBeNull()
        ->and(Graph::configError(['kind' => 'line', 'x' => [-5, 5], 'y' => [-5, 5]]))->toBeNull()
        ->and(Graph::configError(['kind' => 'circle', 'x' => [0, 1]]))->not->toBeNull()
        ->and(Graph::configError(['kind' => 'points', 'x' => [5, -5], 'y' => [-5, 5]]))->not->toBeNull()
        ->and(Graph::configError(['kind' => 'points', 'x' => [-50, 50], 'y' => [-5, 5]]))->not->toBeNull()
        ->and(Graph::configError(['kind' => 'points', 'x' => [-1, 1.5], 'y' => [-5, 5]]))->not->toBeNull()
        ->and(Graph::configError(['kind' => 'number_line', 'x' => [-5, 5], 'y' => [-5, 5]]))->not->toBeNull()
        ->and(Graph::configError(['kind' => 'points', 'x' => [-2, 2], 'y' => [-2, 2], 'step' => 0.5]))->toBeNull();
});

test('points match in any order, with no extras', function () use ($plane) {
    $g = $plane();
    expect(Graph::matches($g, [[2, 3], [-1, 4]], [[-1, 4], [2, 3]]))->toBeTrue()
        ->and(Graph::matches($g, [[2, 3], [-1, 4]], [[2, 3]]))->toBeFalse()
        ->and(Graph::matches($g, [[2, 3]], [[2, 3], [2, 3]]))->toBeFalse()
        ->and(Graph::matches($g, [[2, 3]], [[3, 2]]))->toBeFalse()
        ->and(Graph::matches($g, [[2, 3]], [[2.5, 3]]))->toBeFalse(); // off the step
});

test('any two different points on the key line are right', function () use ($plane) {
    $g = $plane('line');
    $key = [[0, 1], [1, 3]]; // y = 2x + 1
    expect(Graph::matches($g, $key, [[-2, -3], [2, 5]]))->toBeTrue()
        ->and(Graph::matches($g, $key, [[1, 3], [0, 1]]))->toBeTrue()
        ->and(Graph::matches($g, $key, [[0, 1], [0, 1]]))->toBeFalse()
        ->and(Graph::matches($g, $key, [[0, 1], [1, 2]]))->toBeFalse()
        ->and(Graph::matches($g, [[1, -5], [1, 5]], [[1, 0], [1, 2]]))->toBeTrue(); // x = 1
});

test('number-line marks match ends, open or closed, and arrows', function () use ($line) {
    $ray = [['from' => 2, 'to' => null, 'from_closed' => true, 'to_closed' => false]];
    expect(Graph::matches($line, $ray, $ray))->toBeTrue()
        ->and(Graph::matches($line, $ray, [['from' => 2, 'to' => null, 'from_closed' => false, 'to_closed' => false]]))->toBeFalse()
        ->and(Graph::matches($line, $ray, [['from' => 2, 'to' => 10, 'from_closed' => true, 'to_closed' => true]]))->toBeFalse();
    $two = [['from' => -3, 'to' => -3, 'from_closed' => true, 'to_closed' => true], ['from' => 1, 'to' => 4, 'from_closed' => false, 'to_closed' => true]];
    expect(Graph::matches($line, $two, array_reverse($two)))->toBeTrue()
        ->and(Graph::answerError($line, [['from' => 3, 'to' => 1, 'from_closed' => true, 'to_closed' => true]]))->not->toBeNull()
        ->and(Graph::answerError($line, [['from' => null, 'to' => 1, 'from_closed' => true, 'to_closed' => false]]))->not->toBeNull()
        ->and(Graph::answerError($line, [['from' => 1, 'to' => 1, 'from_closed' => false, 'to_closed' => true]]))->not->toBeNull()
        ->and(Graph::answerError($line, []))->not->toBeNull();
});

test('format reads as points, a line or intervals', function () use ($plane, $line) {
    expect(Graph::format($plane(), [[2, 3], [-1, 4]]))->toBe('(2, 3), (−1, 4)')
        ->and(Graph::format($plane('line'), [[0, 1], [1, 3]]))->toBe('the line through (0, 1) and (1, 3)')
        ->and(Graph::format($line, [['from' => 2, 'to' => null, 'from_closed' => true, 'to_closed' => false], ['from' => -3, 'to' => -3, 'from_closed' => true, 'to_closed' => true]]))->toBe('[2, ∞) and {−3}')
        ->and(Graph::format($line, []))->toBe('(nothing plotted)');
});
