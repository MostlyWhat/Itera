<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RememberInertiaPage;
use App\Http\Middleware\SetTeamUrlDefaults;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Wasmer Edge ends TLS at its proxy. Trust the proxy headers, so that
        // Laravel makes HTTPS URLs and secure cookies.
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            RememberInertiaPage::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // ITERA-12: errors show an Itera page, not the default Laravel page.
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            if ($response->request->expectsJson()) {
                return null;
            }

            // An old CSRF token: go back to the page with a message, so that
            // the user can send the form again.
            if ($response->statusCode() === 419) {
                Inertia::flash('toast', ['type' => 'warning', 'message' => __('The page expired. Try again.')]);

                return back(303);
            }

            // Local and testing keep the detailed Laravel error page.
            if (app()->environment(['local', 'testing'])) {
                return null;
            }

            if (in_array($response->statusCode(), [403, 404, 429, 500, 503], true)) {
                return $response->render('ErrorPage', ['status' => $response->statusCode()])
                    ->withSharedData();
            }

            return null;
        });
    })->create();
