<?php

use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

// ITERA-12: production shows the Itera error page. Local and testing keep the
// detailed Laravel page, so each test here acts as production.
beforeEach(function () {
    $this->app['env'] = 'production';
});

test('a missing page shows the Itera error page with status 404', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404));
});

test('another team page shows the Itera error page with status 403', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', $other->currentTeam->slug))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 403)
            ->where('auth.user.id', $user->id));
});

test('a server error shows the Itera error page with status 500', function () {
    Route::middleware('web')->get('/test-server-error', fn () => throw new RuntimeException('Broken'));

    $this->get('/test-server-error')
        ->assertInternalServerError()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 500))
        ->assertDontSee('Broken');
});

test('maintenance mode shows the Itera error page with status 503', function () {
    Route::middleware('web')->get('/test-maintenance', fn () => abort(503));

    $this->get('/test-maintenance')
        ->assertServiceUnavailable()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 503));
});

test('an expired page goes back with a message', function () {
    Route::middleware('web')->post('/test-expired', fn () => throw new TokenMismatchException);

    $this->from('/login')
        ->post('/test-expired')
        ->assertRedirect('/login')
        ->assertStatus(303)
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'warning',
            'message' => 'The page expired. Try again.',
        ]);
});

test('a JSON request gets JSON, not the error page', function () {
    $this->getJson('/no-such-page')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('local development keeps the detailed Laravel error page', function () {
    $this->app['env'] = 'local';

    $response = $this->get('/no-such-page')->assertNotFound();

    expect($response->headers->get('X-Inertia'))->toBeNull()
        ->and($response->getContent())->not->toContain('ErrorPage');
});
