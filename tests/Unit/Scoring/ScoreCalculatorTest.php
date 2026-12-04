<?php

use App\Services\Scoring\ScoreCalculator;

function score(bool $passed, ?int $best = null, int $total = 10, int $hints = 0, int $failed = 0): array
{
    return (new ScoreCalculator)->calculate($passed, $best, $total, $hints, $failed)->toArray();
}

test('the worked examples from the design', function (array $input, array $expected) {
    expect(score(...$input))->toMatchArray($expected);
})->with([
    'pass first try' => [
        ['passed' => true, 'best' => 10],
        ['base' => 100, 'hint_penalty' => 0, 'submit_penalty' => 0, 'total' => 100],
    ],
    'pass, 1 hint, 2 failed submits' => [
        ['passed' => true, 'best' => 10, 'hints' => 1, 'failed' => 2],
        ['base' => 100, 'hint_penalty' => 5, 'submit_penalty' => 6, 'total' => 89],
    ],
    'worst pass: 3 hints, 7 failed submits' => [
        ['passed' => true, 'best' => 10, 'hints' => 3, 'failed' => 7],
        ['base' => 100, 'hint_penalty' => 30, 'submit_penalty' => 15, 'total' => 55],
    ],
    'give up, best 6/10, 1 hint, 1 failed submit' => [
        ['passed' => false, 'best' => 6, 'hints' => 1, 'failed' => 1],
        ['base' => 30, 'hint_penalty' => 5, 'submit_penalty' => 3, 'total' => 22],
    ],
    'give up without submitting' => [
        ['passed' => false, 'best' => null, 'hints' => 1],
        ['base' => 0, 'hint_penalty' => 5, 'submit_penalty' => 0, 'total' => 0],
    ],
]);

test('hints cost 5, then 10, then 15', function (int $hints, int $penalty) {
    expect(score(true, 10, hints: $hints)['hint_penalty'])->toBe($penalty);
})->with([[0, 0], [1, 5], [2, 15], [3, 30], [4, 30]]);

test('failed submits cost 3 each, capped at 15', function (int $failed, int $penalty) {
    expect(score(true, 10, failed: $failed)['submit_penalty'])->toBe($penalty);
})->with([[0, 0], [1, 3], [5, 15], [20, 15]]);

test('the give-up base is rounded from the best submit', function (int $best, int $total, int $base) {
    expect(score(false, $best, $total)['base'])->toBe($base);
})->with([
    'none passed' => [0, 7, 0],
    '1 of 3 (16.67)' => [1, 3, 17],
    '1 of 4 (12.5, half up)' => [1, 4, 13],
    'all but one of 8' => [7, 8, 44],
    'all passed on a submit, then gave up' => [5, 5, 50],
]);

test('the score never drops below zero', function () {
    expect(score(false, 1, 10, hints: 3, failed: 9)['total'])->toBe(0);
});

test('a pass always beats a give-up', function () {
    $worstPass = score(true, 10, hints: 3, failed: 99)['total'];
    $bestGiveUp = score(false, 10, 10)['total'];

    expect($worstPass)->toBe(55)
        ->and($bestGiveUp)->toBe(50)
        ->and($worstPass)->toBeGreaterThan($bestGiveUp);
});

test('impossible attempt data is rejected', function (array $input) {
    score(...$input);
})->with([
    'no tests' => [['passed' => true, 'best' => 0, 'total' => 0]],
    'more passed than exist' => [['passed' => false, 'best' => 11, 'total' => 10]],
    'negative hints' => [['passed' => true, 'best' => 10, 'hints' => -1]],
    'negative failed submits' => [['passed' => true, 'best' => 10, 'failed' => -1]],
])->throws(InvalidArgumentException::class);
