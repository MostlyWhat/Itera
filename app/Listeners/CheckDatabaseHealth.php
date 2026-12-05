<?php

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;

/**
 * Makes the health route (/up) fail when the database does not answer.
 * The route returns 500 when a listener throws an exception.
 */
class CheckDatabaseHealth
{
    public function handle(DiagnosingHealth $event): void
    {
        DB::select('select 1');
    }
}
