<?php

use App\Enums\TaskStatus;
use App\Models\Task;

// ITERA-12 criterion 1: the main planning features work on a computer and on
// a phone. Each page loads without JavaScript errors and without a sideways
// scroll at both sizes.

dataset('main pages', [
    'dashboard' => fn (string $team) => "/$team/dashboard",
    'areas' => fn (string $team) => "/$team/areas",
    'projects' => fn (string $team) => "/$team/projects",
    'priority' => fn (string $team) => "/$team/priority",
    'sprints' => fn (string $team) => "/$team/sprints",
    'sprint history' => fn (string $team) => "/$team/sprints/history",
    'archive' => fn (string $team) => "/$team/archive",
    'planning settings' => fn () => '/settings/planning',
]);

$noSideScroll = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth';

test('a main page fits a phone screen', function (Closure $path) use ($noSideScroll) {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit($path($user->currentTeam->slug))
        ->on()->mobile()
        ->assertNoJavaScriptErrors()
        ->assertScript($noSideScroll);
})->with('main pages');

test('a main page fits a computer screen', function (Closure $path) use ($noSideScroll) {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit($path($user->currentTeam->slug))
        ->on()->desktop()
        ->assertNoJavaScriptErrors()
        ->assertScript($noSideScroll);
})->with('main pages');

test('a phone shows one board column at a time, and the column buttons switch it', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    $page = visit("/{$user->currentTeam->slug}/dashboard")->on()->mobile();

    $page->assertSee('Write the method section')
        ->assertAriaAttribute('nav[aria-label="Board columns"] button:nth-child(1)', 'current', 'true')
        ->click('In Progress 1')
        ->wait(0.6)
        ->assertAriaAttribute('nav[aria-label="Board columns"] button:nth-child(2)', 'current', 'true')
        ->assertScript('document.querySelector(\'[aria-labelledby="column-in_progress"]\').getBoundingClientRect().left < 40');
});

test('a computer shows all three board columns side by side', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->on()->desktop()
        ->assertMissing('nav[aria-label="Board columns"]')
        ->assertSee('Write the method section')
        ->assertSee('Make the group slides')
        ->assertSee('Study for the quiz');
});

test('a phone can move a task to the next column with the arrow button', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->on()->mobile()
        ->click('[aria-label="Move Read chapter 7 to In Progress"]')
        ->wait(0.6)
        ->assertSeeIn('[aria-labelledby="column-in_progress"]', 'Read chapter 7')
        ->assertAriaAttribute('nav[aria-label="Board columns"] button:nth-child(2)', 'current', 'true');

    expect(Task::where('title', 'Read chapter 7')->first()->status)->toBe(TaskStatus::InProgress);
});
