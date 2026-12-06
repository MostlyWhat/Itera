<?php

use App\Enums\StoryPoints;
use App\Enums\TaskStatus;
use App\Models\Area;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\SprintCommitment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Deferred props (load time). The first response of a page leaves out its
| deferred props, and the browser loads them in a second request. These
| macros make that second request, so a test can check all the props.
*/
TestResponse::macro('assertInertiaDeferred', function (Closure $callback): TestResponse {
    /** @var TestResponse $this */
    return $this->assertInertia(fn (Assert $page) => $page->reload($callback, except: 'no-prop'));
});

TestResponse::macro('deferredProps', function (?string $key = null): mixed {
    $props = [];

    /** @var TestResponse $this */
    $this->assertInertiaDeferred(function (Assert $page) use (&$props) {
        $props = $page->toArray()['props'];
    });

    return $key === null ? $props : data_get($props, $key);
});

// Unit tests boot the application for helpers such as today() and the model
// casts, but they never touch the database: no RefreshDatabase here.
pest()->extend(TestCase::class)
    ->in('Unit');

// Browser tests run real pages in Chromium through Playwright. They need
// the built assets: run `pnpm run build` before `php artisan test`.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A student with one Area, one Project, and a Sprint for this week with
 * tasks in each board column. The browser tests use it (ITERA-12).
 */
function studentWithAPlannedWeek(): User
{
    $user = User::factory()->create(['name' => 'Mali Student']);
    $area = Area::factory()->for($user->currentTeam)->create(['name' => 'University']);
    $project = Project::factory()->for($area)->create(['name' => 'Biology 101']);
    $sprint = Sprint::factory()->for($user->currentTeam)->create(['goal' => 'Hand in the lab report']);

    $tasks = [
        ['Write the method section', TaskStatus::Todo, StoryPoints::Five],
        ['Read chapter 7', TaskStatus::Todo, StoryPoints::Two],
        ['Make the group slides', TaskStatus::InProgress, StoryPoints::Three],
        ['Study for the quiz', TaskStatus::Done, StoryPoints::Three],
    ];

    foreach ($tasks as [$title, $status, $points]) {
        $task = Task::factory()->for($project)->create([
            'title' => $title,
            'status' => $status,
            'story_points' => $points,
            'due_date' => today()->addDays(3),
        ]);

        SprintCommitment::factory()->for($sprint)->for($task)->create();
    }

    return $user;
}

/**
 * Wait until Svelte renders the page and its deferred data. A slow CI machine
 * can run axe before the page mounts, and axe then finds an empty page.
 */
function rendered(mixed $page, float $seconds = 5.0): mixed
{
    $until = microtime(true) + $seconds;

    // The page frame, its h1, and no skeleton left: the deferred data loaded.
    $ready = "!!document.querySelector('main') && !!document.querySelector('h1') && !document.querySelector('[aria-busy=\"true\"]')";

    while (! $page->script($ready)) {
        if (microtime(true) > $until) {
            break;
        }

        $page->wait(0.1);
    }

    // Let CSS transitions end (200 ms), so axe measures the final colors.
    $page->wait(0.3);

    return $page;
}
