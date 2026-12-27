<?php

use App\Exceptions\ApiErrorRenderer;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Browser security headers on every response (Lab 8).
        $middleware->append(SecurityHeaders::class);

        // Correlation ids are attached to every API request, including failures.
        $middleware->appendToGroup('api', AssignCorrelationId::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // One JSON error envelope for every /api/* failure (Lab 7, Task 5).
        $exceptions->render(function (Throwable $exception, Request $request) {
            return app(ApiErrorRenderer::class)($exception, $request);
        });
    })->create();
