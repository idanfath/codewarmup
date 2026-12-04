<?php

use App\Services\Judging\OutputMatcher;

test('trailing spaces and trailing blank lines are ignored', function () {
    expect(OutputMatcher::matches("1 2\n3\n", "1 2   \n3\n\n\n"))->toBeTrue()
        ->and(OutputMatcher::matches('7', "7\r\n"))->toBeTrue();
});

test('other differences still count', function () {
    expect(OutputMatcher::matches("1 2\n", "1  2\n"))->toBeFalse()
        ->and(OutputMatcher::matches("1\n2\n", "1\n\n2\n"))->toBeFalse()
        ->and(OutputMatcher::matches("7\n", " 7\n"))->toBeFalse()
        ->and(OutputMatcher::matches("7\n", ''))->toBeFalse();
});
