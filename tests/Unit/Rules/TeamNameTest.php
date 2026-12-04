<?php

use App\Rules\TeamName;
use Illuminate\Support\Facades\Validator;

function teamNamePasses(string $name): bool
{
    return Validator::make(['name' => $name], ['name' => [new TeamName]])->passes();
}

test('a normal team name passes', function () {
    expect(teamNamePasses('Study group'))->toBeTrue();
});

test('a reserved word fails', function (string $name) {
    expect(teamNamePasses($name))->toBeFalse();
})->with(['admin', 'api', 'settings', '404']);

test('the check ignores case and outer spaces', function () {
    expect(teamNamePasses('  ADMIN '))->toBeFalse();
});

test('the first part of an app route is reserved', function () {
    expect(teamNamePasses('dashboard'))->toBeFalse();
});
