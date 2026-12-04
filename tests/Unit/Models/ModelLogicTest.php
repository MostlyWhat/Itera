<?php

use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Models\Sprint;
use App\Models\SprintCommitment;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

/*
 * Model methods that decide from attributes and loaded relations only.
 * Nothing here is saved. "Today" is Monday 23 November 2026.
 */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-23 10:00'));
});

function sprintFor(string $start, SprintStatus $status = SprintStatus::Open): Sprint
{
    $weekStart = CarbonImmutable::parse($start);

    return (new Sprint)->forceFill([
        'week_start' => $weekStart,
        'week_end' => $weekStart->addDays(6),
        'status' => $status,
    ]);
}

describe('Sprint', function () {
    test('the week decides if a sprint is past, current, or upcoming', function (string $start, string $state) {
        $sprint = sprintFor($start);

        expect([
            'past' => $sprint->isPast(),
            'current' => $sprint->isCurrent(),
            'upcoming' => $sprint->isUpcoming(),
        ])->toBe([
            'past' => $state === 'past',
            'current' => $state === 'current',
            'upcoming' => $state === 'upcoming',
        ]);
    })->with([
        'last week' => ['2026-11-16', 'past'],
        'this week' => ['2026-11-23', 'current'],
        'next week' => ['2026-11-30', 'upcoming'],
    ]);

    test('a sprint that ended yesterday is past', function () {
        expect(sprintFor('2026-11-16')->week_end->toDateString())->toBe('2026-11-22')
            ->and(sprintFor('2026-11-16')->isPast())->toBeTrue();
    });

    test('an open past sprint needs a review, and a completed one does not', function () {
        expect(sprintFor('2026-11-16')->needsReview())->toBeTrue()
            ->and(sprintFor('2026-11-16', SprintStatus::Completed)->needsReview())->toBeFalse()
            ->and(sprintFor('2026-11-23')->needsReview())->toBeFalse();
    });

    test('only an open sprint whose week has not ended is editable', function () {
        expect(sprintFor('2026-11-23')->isEditable())->toBeTrue()
            ->and(sprintFor('2026-11-30')->isEditable())->toBeTrue()
            ->and(sprintFor('2026-11-16')->isEditable())->toBeFalse()
            ->and(sprintFor('2026-11-23', SprintStatus::Completed)->isEditable())->toBeFalse();
    });

    test('committed points add up the points of each commitment', function () {
        $sprint = sprintFor('2026-11-23')->setRelation('commitments', collect([
            new SprintCommitment(['committed_points' => 3]),
            new SprintCommitment(['committed_points' => 5]),
            new SprintCommitment(['committed_points' => null]),
        ]));

        expect($sprint->committedPoints())->toBe(8);
    });
});

describe('Task', function () {
    test('a task is overdue only when the deadline passed and it is not done', function (?string $due, TaskStatus $status, bool $overdue) {
        $task = (new Task)->forceFill(['due_date' => $due, 'status' => $status]);

        expect($task->isOverdue())->toBe($overdue);
    })->with([
        'yesterday, to do' => ['2026-11-22', TaskStatus::Todo, true],
        'yesterday, in progress' => ['2026-11-22', TaskStatus::InProgress, true],
        'yesterday, done' => ['2026-11-22', TaskStatus::Done, false],
        'today' => ['2026-11-23', TaskStatus::Todo, false],
        'no deadline' => [null, TaskStatus::Todo, false],
    ]);

    test('subtask progress uses the loaded counts', function () {
        $task = (new Task)->forceFill(['subtasks_count' => 3, 'completed_subtasks_count' => 2]);

        expect($task->subtaskProgress())->toBe(['done' => 2, 'total' => 3, 'percent' => 66]);
    });

    test('a task without subtasks has no progress', function () {
        $task = (new Task)->forceFill(['subtasks_count' => 0]);

        expect($task->subtaskProgress())->toBeNull();
    });
});

describe('User', function () {
    test('the week starts on the day the user chose', function (?int $weekStart, string $expected) {
        $user = (new User)->forceFill(['week_start' => $weekStart]);

        // Wednesday 25 November 2026.
        expect($user->startOfWeek(CarbonImmutable::parse('2026-11-25'))->toDateString())->toBe($expected);
    })->with([
        'Monday' => [1, '2026-11-23'],
        'Sunday' => [0, '2026-11-22'],
        'Saturday' => [6, '2026-11-21'],
        'not set, so Monday' => [null, '2026-11-23'],
    ]);
});
