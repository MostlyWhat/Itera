<?php

// ITERA-12 criterion 3: basic error handling, seen in a real browser.

test('a missing page shows the Itera error page on a phone', function () {
    $this->app['env'] = 'production';

    visit('/no-such-page')
        ->on()->mobile()
        ->assertSee('Error 404')
        ->assertSee('Page not found')
        ->assertSee('Go to the home page')
        ->assertNoAccessibilityIssues(3);
});

test('a request without a network shows a message and keeps the page', function () {
    $user = studentWithAPlannedWeek();
    $this->actingAs($user);

    visit("/{$user->currentTeam->slug}/dashboard")
        ->assertSee('Read chapter 7')
        ->offline()
        ->click('[aria-label="Move Read chapter 7 to In Progress"]')
        ->waitForText('Itera could not reach the server')
        ->assertSee('Write the method section')
        ->online();
});

test('the health check answers in the browser', function () {
    visit('/up')->assertSee('Application up');
});
