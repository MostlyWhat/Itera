<?php

use App\Http\Controllers\Controller;
use App\Priority\TaskOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/*
 * The architecture rules of Itera, as tests. docs/architecture.md explains
 * each layer and pattern that these rules protect.
 */

arch('no debug calls stay in the code')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('each sorting strategy implements TaskOrder (Strategy pattern)')
    ->expect('App\Priority')
    ->classes()
    ->toImplement(TaskOrder::class);

arch('enums are PHP enums')
    ->expect('App\Enums')
    ->toBeEnums();

arch('models extend the Eloquent model')
    ->expect('App\Models')
    ->classes()
    ->toExtend(Model::class);

arch('form requests extend FormRequest')
    ->expect('App\Http\Requests')
    ->classes()
    ->toExtend(FormRequest::class);

arch('controllers extend the base controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend(Controller::class)
    ->ignoring(Controller::class);

arch('controllers and policies use their suffix')
    ->expect('App\Http\Controllers')->toHaveSuffix('Controller')
    ->and('App\Policies')->toHaveSuffix('Policy');

arch('app actions do their work in handle()')
    ->expect('App\Actions')
    ->classes()
    ->toHaveMethod('handle')
    ->ignoring(['App\Actions\Fortify', 'App\Actions\Tasks\CreateWeeklyTasks']);

arch('event listeners do their work in handle() (ITERA-12)')
    ->expect('App\Listeners')
    ->classes()
    ->toHaveMethod('handle');

arch('the domain layers do not depend on the HTTP layer')
    ->expect(['App\Actions', 'App\Queries', 'App\Priority', 'App\Models', 'App\Enums', 'App\Listeners'])
    ->not->toUse('App\Http');
