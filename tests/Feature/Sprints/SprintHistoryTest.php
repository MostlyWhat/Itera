<?php

use App\Enums\StoryPoints;
use App\Enums\TaskStatus;
use App\Models\Area;
use App\Models\Project;
use App\Models\Retrospective;
use App\Models\Sprint;
use App\Models\SprintCommitment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * ITERA-11: the user sees the goal, the points, and the retrospective of each
 * past sprint, and gets a suggested target when planning, from the sprints
 * already reviewed. The history shows what each sprint saved, so later task
 * edits do not change it.
 */

beforeEach(fn () => Carbon::setTestNow('2026-11-23 10:00')); // Monday.
afterEach(fn () => Carbon::setTestNow());

/**
 * Make a user with two reviewed past sprints (8 and 12 completed points),
 * last week's sprint that waits for its review, and this week's sprint.
 *
 * @return array{0: User, 1: string, 2: array<string, Sprint>, 3: Task}
 */
function userWithSprintHistory(): array
{
    $user = User::factory()->create();
    $team = $user->currentTeam;
    $project = Project::factory()->for(Area::factory()->for($team))->create();

    $task = Task::factory()->for($project)->create([
        'title' => 'Write the lab report',
        'story_points' => StoryPoints::Five,
        'status' => TaskStatus::Done,
    ]);

    $sprints = [
        'older' => Sprint::factory()->for($team)->reviewed(8)->create(['week_start' => '2026-11-02', 'goal' => 'Start the lab report', 'target_points' => 10]),
        'reviewed' => Sprint::factory()->for($team)->reviewed(12)->create(['week_start' => '2026-11-09', 'goal' => 'Finish the lab report', 'target_points' => 13]),
        'waiting' => Sprint::factory()->for($team)->create(['week_start' => '2026-11-16', 'goal' => 'Prepare the exam']),
        'current' => Sprint::factory()->for($team)->create(['week_start' => '2026-11-23', 'goal' => 'This week']),
    ];

    SprintCommitment::factory()->for($sprints['reviewed'])->create([
        'task_id' => $task->id,
        'task_title' => 'Write the lab report',
        'committed_points' => 5,
        'closing_status' => 'done',
    ]);

    Retrospective::factory()->for($sprints['reviewed'])->create([
        'went_well' => 'I booked the lab early.',
        'blockers' => 'The printer was broken.',
        'improve_next' => 'Plan fewer points.',
    ]);

    return [$user, $team->slug, $sprints, $task];
}

test('the history lists past sprints, newest first, with their goals and points', function () {
    [$user, $slug, $sprints] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertOk()
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->component('sprints/History')
            ->has('sprints', 3)
            ->where('sprints.0.id', $sprints['waiting']->id)
            ->where('sprints.0.needsReview', true)
            ->where('sprints.0.completedPoints', null)
            ->where('sprints.1.id', $sprints['reviewed']->id)
            ->where('sprints.1.goal', 'Finish the lab report')
            ->where('sprints.1.targetPoints', 13)
            ->where('sprints.1.committedPoints', 5)
            ->where('sprints.1.completedPoints', 12)
            ->where('sprints.1.closing', ['done' => 1, 'carriedOver' => 0, 'dropped' => 0])
            ->where('sprints.2.id', $sprints['older']->id));
});

test('the history leaves out the sprint of this week', function () {
    [$user, $slug, $sprints] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('sprints', fn ($rows) => ! collect($rows)->contains('id', $sprints['current']->id)));
});

test('the history shows the retrospective notes of a reviewed sprint', function () {
    [$user, $slug] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('sprints.1.retrospective', [
                'went_well' => 'I booked the lab early.',
                'blockers' => 'The printer was broken.',
                'improve_next' => 'Plan fewer points.',
            ])
            ->where('sprints.2.retrospective', null));
});

test('editing a task later does not change the history', function () {
    [$user, $slug, $sprints, $task] = userWithSprintHistory();

    $task->update(['title' => 'Rewrite the lab report', 'story_points' => StoryPoints::Thirteen, 'status' => TaskStatus::Todo]);

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('sprints.1.committedPoints', 5)
            ->where('sprints.1.completedPoints', 12)
            ->where('sprints.1.closing.done', 1));

    $this->actingAs($user)
        ->get(route('sprints.show', [$slug, $sprints['reviewed']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commitments.0.title', 'Write the lab report')
            ->where('commitments.0.points', 5)
            ->where('commitments.0.closingStatus', 'done'));
});

test('deleting a task later does not change the history', function () {
    [$user, $slug, , $task] = userWithSprintHistory();

    $task->delete();

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('sprints.1.committedPoints', 5)
            ->where('sprints.1.closing.done', 1));
});

test('the history suggests a target from the reviewed sprints', function () {
    [$user, $slug] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.history', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('suggestion.points', 10)
            ->where('suggestion.sprints', 2)
            ->where('suggestion.average', 10));
});

test('planning a sprint shows the suggested target', function () {
    [$user, $slug] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.index', $slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page->where('suggestion.points', 10));
});

test('an open sprint page shows the suggested target, and a past one does not', function () {
    [$user, $slug, $sprints] = userWithSprintHistory();

    $this->actingAs($user)
        ->get(route('sprints.show', [$slug, $sprints['current']]))
        ->assertInertiaDeferred(fn (Assert $page) => $page->where('suggestion.points', 10));

    $this->actingAs($user)
        ->get(route('sprints.show', [$slug, $sprints['older']]))
        ->assertInertiaDeferred(fn (Assert $page) => $page->where('suggestion', null));
});

test('users can enter their own target instead of the suggestion', function () {
    [$user, $slug] = userWithSprintHistory();

    $this->actingAs($user)
        ->post(route('sprints.store', $slug), ['week_start' => '2026-11-30', 'target_points' => 21])
        ->assertRedirect();

    expect($user->currentTeam->sprints()->whereDate('week_start', '2026-11-30')->value('target_points'))->toBe(21);
});

test('a team without reviewed sprints gets no suggestion', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('sprints.history', $user->currentTeam->slug))
        ->assertOk()
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->has('sprints', 0)
            ->where('suggestion', null));
});

test('guests and other teams cannot see the history', function () {
    [, $slug] = userWithSprintHistory();

    $this->get(route('sprints.history', $slug))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('sprints.history', $slug))
        ->assertForbidden();
});
