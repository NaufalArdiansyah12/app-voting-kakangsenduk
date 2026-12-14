<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->user()?->role === 'admin' && $request->user()->status === 'Aktif' ? 'admin.dashboard' : 'home',
        ));
        $middleware->preventRequestForgery(except: ['payments/midtrans/notification']);
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! $request->routeIs('voting.store')) {
                return $response;
            }

            $code = match (true) {
                $exception instanceof AuthenticationException => 'UNAUTHENTICATED',
                $response->getStatusCode() === 403 => 'FORBIDDEN',
                $response->getStatusCode() === 419 => 'INVALID_CSRF',
                default => null,
            };
            if ($code !== null) {
                $response->headers->set('X-Vote-Code', $code);
            }

            return $response;
        });
    })->create();
