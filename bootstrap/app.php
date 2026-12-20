<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();

        $middleware->alias([
            'active.account' => EnsureActiveAccount::class,
            'role' => EnsureUserRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }
            $firstMessage = collect($e->errors())->flatten()->first() ?: 'Revisa los datos enviados.';

            return response()->json([
                'success' => false,
                'message' => $firstMessage,
                'errors' => $e->errors(),
                'timestamp' => now()->toIso8601String(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Necesitas iniciar sesión.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Tu cuenta no tiene permiso para esta operación.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 403);
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Tu sesión de seguridad venció. Recarga la página e inténtalo de nuevo.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 419);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }
            $status = $e->getStatusCode();
            $message = match ($status) {
                419 => 'Tu sesión de seguridad venció. Recarga la página e inténtalo de nuevo.',
                405 => 'Método no permitido.',
                404 => 'Recurso no encontrado.',
                default => $e->getMessage() ?: 'Error en la solicitud.',
            };

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], $status);
        });
    })->create();
