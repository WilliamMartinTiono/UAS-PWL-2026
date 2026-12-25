<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\EnsurePinIsVerified;
use App\Http\Middleware\SetLocale;
use App\Models\EventLog;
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
        $middleware->web(append: [SetLocale::class]);
        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'pin' => EnsurePinIsVerified::class,
            'access' => EnsureModuleAccess::class,
            'admin' => EnsureAdmin::class,
        ]);
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $e): void {
            try {
                // Only the location is stored here: messages can contain data. Details stay in laravel.log.
                EventLog::record('error', 'exception', class_basename($e).' ('.basename($e->getFile()).':'.$e->getLine().')');
            } catch (Throwable) {
                // The database itself may be the problem.
            }
        });
    })->create();
