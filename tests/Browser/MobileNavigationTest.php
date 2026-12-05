<?php

// ITERA-12: a phone uses a tab bar at the bottom and bottom sheets, as in iOS
// apps. A computer keeps the header links and the side panels.

test('a phone shows the five sections in a tab bar at the bottom', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $team = $user->currentTeam->slug;

    visit("/$team/sprints/history")
        ->on()->mobile()
        ->assertVisible('nav[aria-label="Sections"]')
        ->assertScript('document.querySelectorAll(\'nav[aria-label="Sections"] a\').length', 5)
        ->assertScript('document.querySelector(\'nav[aria-label="Sections"]\').getBoundingClientRect().bottom', 812)
        ->assertAriaAttribute('nav[aria-label="Sections"] a[href$="/sprints"]', 'current', 'page')
        ->click('nav[aria-label="Sections"] a[href$="/priority"]')
        ->wait(0.5)
        ->assertPathIs("/$team/priority");
});

test('a computer has no tab bar', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->on()->desktop()
        ->assertMissing('nav[aria-label="Sections"]');
});

test('a phone opens a task in a bottom sheet', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $project = $user->currentTeam->areas()->first()->projects()->first();

    visit("/{$user->currentTeam->slug}/projects/{$project->id}")
        ->on()->mobile()
        ->click('main ul > li:nth-child(2) .wrap-break-word')
        ->wait(0.7)
        ->assertVisible('[data-vaul-drawer-direction="bottom"]')
        ->assertSeeIn('[data-vaul-drawer-direction="bottom"]', 'Edit task')
        ->assertScript('document.querySelector(\'[data-vaul-drawer-direction="bottom"]\').getBoundingClientRect().bottom', 812);
});

test('a computer opens a task in a side panel', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $project = $user->currentTeam->areas()->first()->projects()->first();

    visit("/{$user->currentTeam->slug}/projects/{$project->id}")
        ->on()->desktop()
        ->click('main ul > li:nth-child(2) .wrap-break-word')
        ->wait(0.7)
        ->assertMissing('[data-vaul-drawer-direction="bottom"]')
        ->assertVisible('[data-slot="sheet-content"]');
});

test('a phone child page has a back button to its parent', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $team = $user->currentTeam->slug;
    $sprint = $user->currentTeam->sprints()->first();

    visit("/$team/sprints/{$sprint->id}")
        ->on()->mobile()
        ->assertSeeIn('header.mobile-bar', 'Sprints')
        ->click('header.mobile-bar a[href$="/sprints"]')
        ->wait(0.5)
        ->assertPathIs("/$team/sprints");
});

test('the phone avatar opens the account sheet with the teams', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->on()->mobile()
        ->click('[aria-label="Open your account and teams"]')
        ->wait(0.7)
        ->assertSeeIn('[data-vaul-drawer-direction="bottom"]', $user->currentTeam->name)
        ->assertSeeIn('[data-vaul-drawer-direction="bottom"]', 'Log out');
});

test('a phone opens a dialog as a bottom sheet and a computer keeps the dialog', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $team = $user->currentTeam->slug;

    visit("/$team/sprints")
        ->on()->mobile()
        ->click('Plan a sprint')
        ->wait(0.7)
        ->assertVisible('[data-vaul-drawer-direction="bottom"][data-slot="dialog-content"]')
        ->assertScript('document.querySelector(\'[data-slot="dialog-content"]\').getBoundingClientRect().bottom', 812);

    visit("/$team/sprints")
        ->on()->desktop()
        ->click('Plan a sprint')
        ->wait(0.7)
        ->assertVisible('[data-slot="dialog-content"]')
        ->assertMissing('[data-vaul-drawer-direction="bottom"]');
});

test('a phone opens an action menu at the bottom of the screen', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $project = $user->currentTeam->areas()->first()->projects()->first();

    visit("/{$user->currentTeam->slug}/projects/{$project->id}")
        ->on()->mobile()
        ->click('[aria-label="Actions for Biology 101"]')
        ->wait(0.5)
        ->assertSee('Edit project')
        ->assertScript('document.querySelector(\'[data-slot="dropdown-menu-content"]\').getBoundingClientRect().bottom > 790');
});

test('a phone settings page shows its name and a segmented control', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit('/settings/planning')
        ->on()->mobile()
        ->assertSee('First day of the week')
        ->assertAriaAttribute('nav[aria-label="Settings"] a[href$="/settings/planning"]', 'current', 'page')
        ->assertScript('document.querySelector(\'nav[aria-label="Settings"] a[aria-current="page"]\').getBoundingClientRect().right <= 375')
        ->click('nav[aria-label="Settings"] a[href$="/settings/profile"]')
        ->wait(0.5)
        ->assertPathIs('/settings/profile');
});
