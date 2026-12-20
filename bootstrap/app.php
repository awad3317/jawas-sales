<?php

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureDistributor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->group(base_path('routes/distributor.php'));

            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'distributor' => EnsureDistributor::class,
            'admin' => EnsureAdminRole::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request): ?string => $request->is('api/*') ? null : '/app'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (DomainValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendValidationError(
                    $e->domainMessage,
                    $e->errors(),
                    $e->status
                );
            }

            return null;
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendValidationError(
                    'بيانات الإدخال غير صالحة.',
                    $e->errors(),
                    $e->status
                );
            }

            return null;
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendError(
                    'غير مصرح بالدخول. يرجى تسجيل الدخول أولاً.',
                    [],
                    401
                );
            }

            return null;
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendError(
                    $e->getMessage() !== '' ? $e->getMessage() : 'غير مصرح لك بتنفيذ هذا الإجراء.',
                    [],
                    403
                );
            }

            return null;
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendError(
                    'المورد المطلوب غير موجود.',
                    [],
                    404
                );
            }

            return null;
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponseClass::sendError(
                    'عدد المحاولات تجاوز الحد المسموح به. يرجى الانتظار قليلاً والمحاولة مجدداً.',
                    [],
                    429
                );
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (
                $request->is('api/*')
                && ! config('app.debug')
                && ! $e instanceof HttpExceptionInterface
                && ! $e instanceof ValidationException
                && ! $e instanceof DomainValidationException
                && ! $e instanceof AuthenticationException
                && ! $e instanceof AuthorizationException
            ) {
                return ApiResponseClass::sendError(
                    'حدث خطأ غير متوقع، يرجى المحاولة لاحقاً.',
                    [],
                    500
                );
            }

            return null;
        });
    })->create();
