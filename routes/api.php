<?php

use App\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

/*
 * Integrator-facing API. Merge into your routes/api.php.
 * Run `php artisan install:api` first if this app has no api routes yet.
 */
Route::middleware('auth.integrator')->prefix('v1')->group(function () {
    Route::post('sessions', [SessionController::class, 'store']);
    Route::get('sessions/{id}', [SessionController::class, 'show']);
    Route::post('sessions/{id}/cancel', [SessionController::class, 'cancel']);
});
