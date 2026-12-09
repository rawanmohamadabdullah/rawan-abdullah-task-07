<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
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
    // An API has no login page, so never redirect guests.
    $middleware->redirectGuestsTo(fn (Request $request) => null);
})
    ->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);

    $exceptions->render(function (ValidationException $e, Request $request) {
        return response()->json([
            'success' => false,
            'message' => 'The given data was invalid.',
            'data' => null,
            'errors' => $e->errors(),
        ], 422);
    });

    $exceptions->render(function (AuthenticationException $e, Request $request) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated.',
            'data' => null,
            'errors' => null,
        ], 401);
    });

    $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
        $status = $e->getStatusCode();

        $message = match ($status) {
            403 => 'You are not allowed to access this resource.',
            404 => 'The requested resource was not found.',
            405 => 'This method is not allowed for this endpoint.',
            default => $e->getMessage() ?: 'The request failed.',
        };

        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => null,
        ], $status);
    });

    $exceptions->render(function (Throwable $e, Request $request) {
        return response()->json([
            'success' => false,
            'message' => config('app.debug') ? $e->getMessage() : 'Server error.',
            'data' => null,
            'errors' => null,
        ], 500);
    });
})->create();
