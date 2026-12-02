<?php

declare(strict_types=1);

use App\Kernel\Http\Middleware\MarkPublic;
use App\Modules\Identity\Http\Controllers\InvitationController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted at /api (version prefix /api/v1). Contract: api/openapi/lumret-v1.yaml.
// Every route must be authenticated or explicitly marked "public" (tests/Feature/Kernel/RouteMarkerTest).

Route::prefix('v1')->group(static function (): void {
    // Identity — invitation acceptance (PHASE-03 spec S3). Public: the token is the credential.
    Route::middleware([MarkPublic::ALIAS])->group(static function (): void {
        Route::get('/invitations/{token}', [InvitationController::class, 'show'])
            ->middleware('throttle:invitation-read')->name('invitations.show');
        Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])
            ->middleware('throttle:invitation-accept')->name('invitations.accept');
    });
});
