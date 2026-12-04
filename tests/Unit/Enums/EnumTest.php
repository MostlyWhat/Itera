<?php

use App\Enums\ClosingStatus;
use App\Enums\SortingMode;
use App\Enums\StoryPoints;
use App\Enums\TaskStatus;
use App\Enums\TeamPermission;
use App\Enums\TeamRole;
use App\Priority\BalancedOrder;
use App\Priority\DeadlineOrder;
use App\Priority\StackOrder;

test('story points use the Fibonacci scale from 1 to 21', function () {
    expect(StoryPoints::values())->toBe([1, 2, 3, 5, 8, 13, 21]);
});

test('each task status has a label', function (TaskStatus $status, string $label) {
    expect($status->label())->toBe($label);
})->with([
    [TaskStatus::Todo, 'To Do'],
    [TaskStatus::InProgress, 'In Progress'],
    [TaskStatus::Done, 'Done'],
]);

test('each closing status has the label the review shows', function (ClosingStatus $status, string $label) {
    expect($status->label())->toBe($label);
})->with([
    [ClosingStatus::Done, 'Done'],
    [ClosingStatus::CarriedOver, 'Planned again'],
    [ClosingStatus::Dropped, 'Back to backlog'],
]);

test('each sorting mode names its strategy', function (SortingMode $mode, string $strategy) {
    expect($mode->strategy())->toBeInstanceOf($strategy)
        ->and($mode->label())->not->toBeEmpty()
        ->and($mode->description())->not->toBeEmpty();
})->with([
    [SortingMode::Stack, StackOrder::class],
    [SortingMode::Deadline, DeadlineOrder::class],
    [SortingMode::Balanced, BalancedOrder::class],
]);

test('the balanced description uses the same number of days as the strategy', function () {
    expect(SortingMode::Balanced->description())->toContain(BalancedOrder::SOON_DAYS.' days');
});

describe('TeamRole', function () {
    test('the owner has every permission', function () {
        expect(TeamRole::Owner->permissions())->toBe(TeamPermission::cases());
    });

    test('an admin can manage the team and invitations, but not members', function () {
        expect(TeamRole::Admin->hasPermission(TeamPermission::UpdateTeam))->toBeTrue()
            ->and(TeamRole::Admin->hasPermission(TeamPermission::CreateInvitation))->toBeTrue()
            ->and(TeamRole::Admin->hasPermission(TeamPermission::RemoveMember))->toBeFalse()
            ->and(TeamRole::Admin->hasPermission(TeamPermission::DeleteTeam))->toBeFalse();
    });

    test('a member has no team permissions', function () {
        expect(TeamRole::Member->permissions())->toBe([]);
    });

    test('roles compare by level', function () {
        expect(TeamRole::Owner->isAtLeast(TeamRole::Admin))->toBeTrue()
            ->and(TeamRole::Admin->isAtLeast(TeamRole::Admin))->toBeTrue()
            ->and(TeamRole::Member->isAtLeast(TeamRole::Admin))->toBeFalse();
    });

    test('the owner role cannot be assigned', function () {
        expect(TeamRole::assignable())->toBe([
            ['value' => 'admin', 'label' => 'Admin'],
            ['value' => 'member', 'label' => 'Member'],
        ]);
    });
});
