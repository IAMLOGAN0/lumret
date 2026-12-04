<?php

declare(strict_types=1);

use App\Kernel\Errors\ProblemRenderer;
use App\Kernel\Http\Middleware\AssignRequestId;
use App\Kernel\Http\Middleware\MarkPublic;
use App\Kernel\Observability\ErrorReporter;
use App\Kernel\Observability\TraceRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use OpenTelemetry\API\Trace\Span;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: static function (): void {
            Route::middleware(MarkPublic::ALIAS)->group(__DIR__.'/../routes/health.php');
        },
    )
    ->withMiddleware(static function (Middleware $middleware): void {
        // Order: request id first, then the request span (which records the id).
        $middleware->prepend([AssignRequestId::class, TraceRequests::class]);
        $middleware->alias([MarkPublic::ALIAS => MarkPublic::class]);
        // Staff SPA API: same-origin session cookie + CSRF token (DEC-019); sessions end when the user's
        // auth_version changes or the user is deactivated (EnsureSessionIsValid, F-006).
        $middleware->group('spa', [
            Illuminate\Cookie\Middleware\EncryptCookies::class,
            Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            Illuminate\Session\Middleware\StartSession::class,
            Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            App\Modules\Identity\Http\Middleware\EnsureSessionIsValid::class,
        ]);
    })
    ->withExceptions(static function (Exceptions $exceptions): void {
        // Laravel's own logging stays on (JSON, redacted); these hooks add error tracking and span events.
        $exceptions->report(static function (Throwable $e): void {
            app(ErrorReporter::class)->report($e);
            Span::getCurrent()->recordException($e);
        });

        $exceptions->render(static function (Throwable $e, Request $request) {
            $renderer = app(ProblemRenderer::class);

            return $renderer->handles($request) ? $renderer->render($e, $request) : null;
        });
    })->create();
