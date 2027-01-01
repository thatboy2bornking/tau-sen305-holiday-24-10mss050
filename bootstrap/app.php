<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* response — including 401, 403, 404, 422, 429 and 500 —
        // is rendered as JSON, so API clients never receive an HTML redirect
        // or an exception page. Browser requests keep Laravel's normal
        // behaviour.
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Replace framework 404 messages (which can contain model class
        // names) with a short, consistent message for API clients.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // Only the explicit unpublished-post message is kept; model,
            // route and other framework 404 messages become the same short
            // resource message so API clients get a consistent shape.
            $message = $e->getMessage() === 'Post not found.'
                ? 'Post not found.'
                : 'Resource not found.';

            return response()->json(['message' => $message], 404);
        });

        // Render every other HTTP exception for API routes (401, 403, 405,
        // 429, ...) as a short JSON message with its original status and
        // headers, so debug mode never adds stack traces to API errors.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = $e->getMessage() !== ''
                ? $e->getMessage()
                : (SymfonyResponse::$statusTexts[$status] ?? 'Error');

            return response()->json(['message' => $message], $status, $e->getHeaders());
        });

        // Unexpected API exceptions are still reported and logged by Laravel,
        // but the client only receives a generic message: no SQL, file paths,
        // exception classes, or stack traces.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof HttpExceptionInterface) {
                return null;
            }

            return response()->json(['message' => 'Server Error.'], 500);
        });
    })->create();
