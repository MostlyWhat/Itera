<?php

use App\Models\Area;
use App\Models\Project;
use App\Models\Task;
use App\Priority\BalancedOrder;
use App\Priority\DeadlineOrder;
use App\Priority\StackOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/*
 * The in-memory sort() of each TaskOrder strategy (FR-5). The models are
 * never saved: each Task gets its Project and Area as loaded relations.
 */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-23 10:00'));

    // The stack: "Study" is above "Life". Inside "Study", "Thesis" is above "Exams".
    $study = (new Area)->forceFill(['id' => 1, 'position' => 0]);
    $life = (new Area)->forceFill(['id' => 2, 'position' => 1]);

    $this->thesis = (new Project)->forceFill(['id' => 10, 'position' => 0])->setRelation('area', $study);
    $this->exams = (new Project)->forceFill(['id' => 11, 'position' => 1])->setRelation('area', $study);
    $this->home = (new Project)->forceFill(['id' => 20, 'position' => 0])->setRelation('area', $life);
});

function orderTask(int $id, Project $project, ?string $due = null): Task
{
    return (new Task)
        ->forceFill(['id' => $id, 'title' => "Task {$id}", 'due_date' => $due])
        ->setRelation('project', $project);
}

/**
 * @param  Collection<int, Task>  $tasks
 * @return list<int>
 */
function orderIds(Collection $tasks): array
{
    return $tasks->pluck('id')->all();
}

describe('StackOrder', function () {
    test('the top area and the top project come first', function () {
        $tasks = collect([
            orderTask(1, $this->home, '2026-11-20'),
            orderTask(2, $this->exams),
            orderTask(3, $this->thesis),
        ]);

        expect(orderIds((new StackOrder)->sort($tasks)))->toBe([3, 2, 1]);
    });

    test('inside one project, the nearest deadline comes first and no deadline comes last', function () {
        $tasks = collect([
            orderTask(1, $this->thesis),
            orderTask(2, $this->thesis, '2026-12-01'),
            orderTask(3, $this->thesis, '2026-11-25'),
        ]);

        expect(orderIds((new StackOrder)->sort($tasks)))->toBe([3, 2, 1]);
    });

    test('the task id breaks a full tie', function () {
        $tasks = collect([
            orderTask(9, $this->thesis, '2026-11-25'),
            orderTask(4, $this->thesis, '2026-11-25'),
        ]);

        expect(orderIds((new StackOrder)->sort($tasks)))->toBe([4, 9]);
    });

    test('the area id breaks a tie in area position', function () {
        $first = (new Area)->forceFill(['id' => 5, 'position' => 0]);
        $second = (new Area)->forceFill(['id' => 6, 'position' => 0]);

        $tasks = collect([
            orderTask(1, (new Project)->forceFill(['id' => 30, 'position' => 0])->setRelation('area', $second)),
            orderTask(2, (new Project)->forceFill(['id' => 31, 'position' => 0])->setRelation('area', $first)),
        ]);

        expect(orderIds((new StackOrder)->sort($tasks)))->toBe([2, 1]);
    });
});

describe('DeadlineOrder', function () {
    test('the nearest deadline comes first, across areas', function () {
        $tasks = collect([
            orderTask(1, $this->thesis, '2026-12-10'),
            orderTask(2, $this->home, '2026-11-24'),
            orderTask(3, $this->exams, '2026-11-20'),
        ]);

        expect(orderIds((new DeadlineOrder)->sort($tasks)))->toBe([3, 2, 1]);
    });

    test('tasks without a deadline come last', function () {
        $tasks = collect([
            orderTask(1, $this->thesis),
            orderTask(2, $this->home, '2026-12-31'),
        ]);

        expect(orderIds((new DeadlineOrder)->sort($tasks)))->toBe([2, 1]);
    });

    test('the priority stack breaks a tie in deadline', function () {
        $tasks = collect([
            orderTask(1, $this->home, '2026-11-25'),
            orderTask(2, $this->exams, '2026-11-25'),
            orderTask(3, $this->thesis, '2026-11-25'),
        ]);

        expect(orderIds((new DeadlineOrder)->sort($tasks)))->toBe([3, 2, 1]);
    });
});

describe('BalancedOrder', function () {
    test('urgency puts a task in one of three groups', function (?string $due, int $group) {
        expect(BalancedOrder::urgency(orderTask(1, $this->thesis, $due)))->toBe($group);
    })->with([
        'overdue' => ['2026-11-22', 0],
        'due today' => ['2026-11-23', 1],
        'due on the last soon day' => ['2026-11-26', 1],
        'due the day after' => ['2026-11-27', 2],
        'no deadline' => [null, 2],
    ]);

    test('overdue first, then due soon, then the stack', function () {
        $tasks = collect([
            orderTask(1, $this->thesis, '2026-12-20'),
            orderTask(2, $this->home, '2026-11-24'),
            orderTask(3, $this->home, '2026-11-01'),
            orderTask(4, $this->thesis),
        ]);

        expect(orderIds((new BalancedOrder)->sort($tasks)))->toBe([3, 2, 1, 4]);
    });

    test('inside one group, the stack decides before the deadline', function () {
        $tasks = collect([
            orderTask(1, $this->home, '2026-11-24'),
            orderTask(2, $this->thesis, '2026-11-26'),
        ]);

        expect(orderIds((new BalancedOrder)->sort($tasks)))->toBe([2, 1]);
    });
});
