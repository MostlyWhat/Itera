<?php

use Inertia\Testing\AssertableInertia as Assert;

// Load time: the page shows first, and its main data loads in a second
// request (Inertia deferred props). The first response must leave the data
// out and name it in the deferred groups, so the browser asks for it.

test('the dashboard sends the board in a second request', function () {
    $user = studentWithAPlannedWeek();

    $response = $this->actingAs($user)->get(route('dashboard', $user->currentTeam->slug));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->missing('board')
        ->missing('setup')
        ->has('pendingInvitations')
        ->etc());

    // Both props load together, in one second request.
    expect($response->viewData('page')['deferredProps'])->toBe(['board' => ['board', 'setup']]);

    $this->actingAs($user)
        ->get(route('dashboard', $user->currentTeam->slug))
        ->assertInertiaDeferred(fn (Assert $page) => $page
            ->where('board.sprint.goal', 'Hand in the lab report')
            ->where('setup', null)
            ->etc());
});

test('the priority page sends the task queue in a second request', function () {
    $user = studentWithAPlannedWeek();

    $this->actingAs($user)
        ->get(route('priority', $user->currentTeam->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->component('priority/Index')
            ->missing('tasks')
            ->has('areas')
            ->etc());

    expect($this->actingAs($user)->get(route('priority', $user->currentTeam->slug))->deferredProps('tasks'))
        ->toHaveCount(3);
});

test('the sprint history sends the past sprints in a second request', function () {
    $user = studentWithAPlannedWeek();

    $this->actingAs($user)
        ->get(route('sprints.history', $user->currentTeam->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sprints/History')
            ->missing('sprints')
            ->missing('suggestion')
            ->etc());
});
