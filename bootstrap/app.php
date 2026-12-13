<?php

use App\Exceptions\AppException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\NoStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'admin.can' => EnsureAdminPermission::class,
            'no-store' => NoStore::class,
        ]);

        $middleware->appendToGroup('web', EnsureNotSuspended::class);
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);

        $middleware->redirectGuestsTo(function (Request $request) {
            $next = $request->isMethod('GET') ? '&next='.urlencode($request->getRequestUri()) : '';

            return '/auth?mode=login'.$next;
        });
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $isJson = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $isJson($request));

        // Error contract: { "error": "<message>", "code": "<CODE>" }
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }

            return response()->json(['error' => 'Please sign in to continue.', 'code' => 'AUTH_REQUIRED'], 401);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }

            return response()->json([
                'error' => collect($e->errors())->flatten()->first() ?? 'The given data was invalid.',
                'code' => 'VALIDATION_ERROR',
                'details' => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }

            return response()->json(['error' => 'Not found', 'code' => 'NOT_FOUND'], 404);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }

            return response()->json(['error' => 'Not found', 'code' => 'NOT_FOUND'], 404);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }

            return response()->json(
                ['error' => 'Too many requests. Please slow down and try again shortly.', 'code' => 'RATE_LIMITED'],
                429,
                $e->getHeaders()
            );
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isJson) {
            if (! $isJson($request)) {
                return null;
            }
            $status = $e->getStatusCode();
            $message = $e->getMessage() !== '' ? $e->getMessage() : (Response::$statusTexts[$status] ?? 'Error');
            $code = $status === 419 ? 'CSRF_MISMATCH' : ($status === 404 ? 'NOT_FOUND' : 'APP_ERROR');
            if ($status === 419) {
                $message = 'Your session expired. Please refresh the page and try again.';
            }

            return response()->json(['error' => $message, 'code' => $code], $status, $e->getHeaders());
        });

        // Anything unexpected on JSON routes: opaque 500 (still reported).
        $exceptions->render(function (Throwable $e, Request $request) use ($isJson) {
            if (! $isJson($request) || $e instanceof AppException) {
                return null;
            }

            return response()->json(['error' => 'Something went wrong', 'code' => 'INTERNAL_ERROR'], 500);
        });
    })->create();
