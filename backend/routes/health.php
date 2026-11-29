<?php

declare(strict_types=1);

use App\Kernel\Health\HealthController;
use Illuminate\Support\Facades\Route;

// Loaded with the "public" marker (bootstrap/app.php): probes for orchestrators and load balancers.
Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');
