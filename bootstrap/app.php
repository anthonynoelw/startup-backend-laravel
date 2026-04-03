<?php

use App\Enums\ApiErrorCodeEnum;
use App\Http\Middleware\LanguageNegotiationMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'language.negotiate' => LanguageNegotiationMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! $request->expectsJson() || $exception->getStatusCode() !== 403) {
                return null;
            }

            $message = $exception->getMessage();

            return match ($message) {
                'Your email address is not verified.' => response()->json([
                    'message' => __('Your email address is not verified.'),
                    'code' => ApiErrorCodeEnum::EMAIL_NOT_VERIFIED->value,
                ], 403),
                'Unauthorized' => response()->json([
                    'message' => __('Unauthorized'),
                    'code' => ApiErrorCodeEnum::UNAUTHORIZED->value,
                ], 403),
                default => null,
            };
        });

        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('The verification link is invalid or has expired.'),
                    'code' => ApiErrorCodeEnum::INVALID_SIGNATURE->value,
                ], 403);
            }

            return response()->view('auth.verify-email-invalid', status: 403);
        });
    })->create();
