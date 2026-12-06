<?php

use Illuminate\Support\Facades\DB;

// ITERA-12: /up is the health check. The deploy wait script calls it.
test('the health check passes when the app and the database work', function () {
    $this->get('/up')->assertOk();
});

test('the health check fails when the database does not answer', function () {
    $database = DB::getFacadeRoot();
    DB::shouldReceive('select')->once()->with('select 1')->andThrow(new RuntimeException('Connection refused'));

    $this->get('/up')->assertInternalServerError();

    // Give the real database back, so that RefreshDatabase can roll back.
    DB::swap($database);
});
