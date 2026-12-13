<?php

use App\Http\Middleware\EnsureSingleSession;
use App\Http\Middleware\RequireAdministrator;
use App\Http\Middleware\RequireChangedPassword;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'single.session' => EnsureSingleSession::class,
            'permission' => RequirePermission::class,
            'admin' => RequireAdministrator::class,
            'password.changed' => RequireChangedPassword::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException $exception, Request $request) {
            if ($request->expectsJson() && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'El registro ya existe. Actualiza los datos e intenta nuevamente.'], 409);
            }

            return null;
        });
    })
    ->create();
