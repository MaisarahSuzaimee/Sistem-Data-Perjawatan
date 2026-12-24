<?php

use App\Filament\Support\BlockedForeignKeyDelete;
use App\Http\Middleware\PreventSearchIndexing;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/app/login');
        $middleware->prepend(PreventSearchIndexing::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException $exception) {
            if (! BlockedForeignKeyDelete::matches($exception)) {
                return null;
            }

            BlockedForeignKeyDelete::notify();

            return back();
        });
    })->create();
