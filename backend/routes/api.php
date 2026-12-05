<?php

declare(strict_types=1);

use App\Kernel\Http\Middleware\MarkPublic;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\InvitationController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted at /api (version prefix /api/v1). Contract: api/openapi/lumret-v1.yaml.
// Every route must be authenticated or explicitly marked "public" (tests/Feature/Kernel/RouteMarkerTest).
// All of /api/v1 runs in the "spa" group: session cookie + CSRF token (DEC-019).

Route::prefix('v1')->middleware('spa')->group(static function (): void {
    Route::middleware([MarkPublic::ALIAS])->group(static function (): void {
        // Identity — invitation acceptance (PHASE-03 spec S3). The token is the credential.
        Route::get('/invitations/{token}', [InvitationController::class, 'show'])
            ->middleware('throttle:invitation-read')->name('invitations.show');
        Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])
            ->middleware('throttle:invitation-accept')->name('invitations.accept');

        // Identity — session, sign-in, password reset (spec S4, S7). Throttling of sign-in lives in LoginService.
        Route::get('/auth/session', [AuthController::class, 'session'])->name('auth.session');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->name('auth.forgot-password');
        Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:reset-password')->name('auth.reset-password');
    });

    Route::middleware(['auth:web'])->group(static function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/confirm-password', [AuthController::class, 'confirmPassword'])
            ->middleware('throttle:confirm-password')->name('auth.confirm-password');
    });
});
