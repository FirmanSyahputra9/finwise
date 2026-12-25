<?php

use App\Http\Middleware\EnvironmentMaintenanceMode;
use App\Http\Middleware\PurgeExpiredUserDeletions;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(EnvironmentMaintenanceMode::class);
        $middleware->encryptCookies(except: ['finwise_maganghub_visibility']);
        $middleware->web(append: [SetLocale::class, PurgeExpiredUserDeletions::class]);
        $middleware->api(append: [SetApiLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = match (true) {
                $exception instanceof ValidationException => 422,
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException => 404,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                409 => 'conflict',
                422 => 'validation_failed',
                429 => 'too_many_requests',
                default => 'server_error',
            };

            return response()->json([
                'error' => [
                    'message' => match ($status) {
                        409 => __('api.resource_conflict'),
                        422 => __('api.validation_failed'),
                        default => __('api.http_error'),
                    },
                    'code' => $code,
                    'errors' => $exception instanceof ValidationException ? $exception->errors() : (object) [],
                ],
            ], $status);
        });
    })->create();
