<?php

use App\Http\Controllers\VerificationFlowController;
use Illuminate\Support\Facades\Route;

/*
 * User-facing hosted flow.
 * The {session} parameter is the verification session UUID.
 */
Route::prefix('v')->name('verification.')->group(function () {
    Route::get('{session}', [VerificationFlowController::class, 'show'])->name('show');
    Route::post('{session}/media', [VerificationFlowController::class, 'storeMedia'])->name('media');
    Route::post('{session}/complete', [VerificationFlowController::class, 'complete'])->name('complete');
    Route::get('{session}/status', [VerificationFlowController::class, 'status'])->name('status');
});

// Admin dashboard routes (Firebase auth).
require __DIR__ . '/admin.php';
