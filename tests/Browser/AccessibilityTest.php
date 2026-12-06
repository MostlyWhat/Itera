<?php

// ITERA-12 criterion 2: keyboard navigation and clear labels. axe checks every
// rule level, from critical to minor, on a phone and on a computer.

test('the main pages have no accessibility issues', function (string $device) {
    $user = studentWithAPlannedWeek();
    $team = $user->currentTeam->slug;
    $sprint = $user->currentTeam->sprints()->first();
    $project = $user->currentTeam->areas()->first()->projects()->first();
    $this->actingAs($user);

    $paths = [
        "/$team/dashboard",
        "/$team/areas",
        "/$team/projects",
        "/$team/projects/{$project->id}",
        "/$team/priority",
        "/$team/sprints",
        "/$team/sprints/{$sprint->id}",
        "/$team/sprints/history",
        "/$team/archive",
        '/settings/profile',
        '/settings/planning',
        '/settings/teams',
    ];

    foreach ($paths as $path) {
        $page = visit($path);
        rendered($device === 'phone' ? $page->on()->mobile() : $page->on()->desktop())
            ->assertNoAccessibilityIssues(3);
    }
})->with(['phone', 'computer']);

test('the pages for guests have no accessibility issues', function () {
    foreach (['/', '/login', '/register', '/forgot-password'] as $path) {
        rendered(visit($path)->on()->mobile())->assertNoAccessibilityIssues(3);
    }
});

test('the first Tab stop skips to the main content', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    $firstTabStop = <<<'JS'
        [...document.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')]
            .find((el) => el.tabIndex >= 0 && !el.disabled)
            ?.getAttribute('href')
    JS;

    visit("/{$user->currentTeam->slug}/dashboard")
        ->assertScript($firstTabStop, '#main-content')
        // The link is hidden until it has the focus.
        ->assertScript('document.querySelector("a[href=\'#main-content\']").getBoundingClientRect().width', 1)
        ->assertScript('(() => { const link = document.querySelector("a[href=\'#main-content\']"); link.focus(); return link.getBoundingClientRect().width > 100; })()')
        ->keys('a[href="#main-content"]', 'Enter')
        ->assertScript('document.activeElement.id', 'main-content');
});

test('a user can sign in with the keyboard only', function () {
    $user = studentWithAPlannedWeek();

    visit('/login')
        ->on()->mobile()
        ->keys('#email', [...str_split($user->email)])
        ->keys('#password', [...str_split('password'), 'Enter'])
        ->wait(1)
        ->assertPathIs("/{$user->currentTeam->slug}/dashboard");
});

test('the keyboard moves a board card and the focus stays on the card', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->on()->desktop()
        ->keys('[aria-label="Move Read chapter 7 to In Progress"]', 'Enter')
        ->wait(0.6)
        ->assertSeeIn('[aria-labelledby="column-in_progress"]', 'Read chapter 7')
        ->assertScript('document.activeElement.getAttribute("aria-label")', 'Move Read chapter 7 to Done');
});

test('the icon buttons and inputs on the board and the sprint page have names', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);
    $team = $user->currentTeam->slug;

    $unnamed = <<<'JS'
        [...document.querySelectorAll('button, a[href], input:not([type=hidden]), select, textarea')]
            .filter((el) => el.offsetParent !== null)
            .filter((el) => {
                const label = el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.textContent.trim() || el.title || el.placeholder;
                const forLabel = el.id && document.querySelector(`label[for="${el.id}"]`);
                return !label && !forLabel && !el.closest('label');
            }).length
    JS;

    visit("/$team/dashboard")->assertScript($unnamed, 0);
    visit("/$team/sprints/{$user->currentTeam->sprints()->first()->id}")->assertScript($unnamed, 0);
});
