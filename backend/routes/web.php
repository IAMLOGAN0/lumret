<?php

declare(strict_types=1);

use App\Kernel\Http\Middleware\MarkPublic;
use App\Kernel\Http\Middleware\PublicPageSecurityHeaders;
use App\Kernel\Runtime\RuntimePreviewController;
use Illuminate\Support\Facades\Route;

// Server-rendered public surfaces (survey runtime pages from Phase 10). The staff UI is the React SPA in frontend/.
Route::middleware([MarkPublic::ALIAS, PublicPageSecurityHeaders::class])->group(static function (): void {
    // Layout preview; answers 404 outside local/testing (RuntimePreviewController).
    Route::get('/r/_shell', RuntimePreviewController::class)->name('runtime.preview');
});
