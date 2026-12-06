<?php

use App\Listeners\CheckDatabaseHealth;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;

// ITERA-12: the listener behind the /up health check, without the HTTP route.

test('the check asks the database for one row', function () {
    DB::shouldReceive('select')->once()->with('select 1')->andReturn([(object) ['1' => 1]]);

    (new CheckDatabaseHealth)->handle(new DiagnosingHealth);
});

test('the check throws when the database does not answer', function () {
    DB::shouldReceive('select')->once()->andThrow(new RuntimeException('Connection refused'));

    (new CheckDatabaseHealth)->handle(new DiagnosingHealth);
})->throws(RuntimeException::class, 'Connection refused');
