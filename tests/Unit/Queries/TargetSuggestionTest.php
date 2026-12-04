<?php

use App\Queries\TargetSuggestion;

test('the suggestion is the rounded average of the completed points', function () {
    expect(TargetSuggestion::fromPoints([13, 8, 10]))->toBe([
        'points' => 10,
        'sprints' => 3,
        'average' => 10.3,
    ]);
});

test('half a point rounds up', function () {
    expect(TargetSuggestion::fromPoints([5, 6])['points'])->toBe(6);
});

test('one reviewed sprint gives its own points', function () {
    expect(TargetSuggestion::fromPoints([7]))->toBe([
        'points' => 7,
        'sprints' => 1,
        'average' => 7.0,
    ]);
});

test('a sprint with zero points still counts in the average', function () {
    expect(TargetSuggestion::fromPoints([0, 3, 3])['average'])->toBe(2.0);
});

test('the suggestion is at least one point', function () {
    expect(TargetSuggestion::fromPoints([1, 0, 0])['points'])->toBe(1);
});

test('there is no suggestion without completed points', function (array $points) {
    expect(TargetSuggestion::fromPoints($points))->toBeNull();
})->with([
    'no sprints' => [[]],
    'only zeros' => [[0, 0, 0]],
]);
