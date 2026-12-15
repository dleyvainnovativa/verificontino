<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IntegratorsController;
use App\Http\Controllers\Admin\SessionsController;
use Illuminate\Support\Facades\Route;

/*
 * Admin dashboard. Merge into routes/web.php (or load as its own file).
 * The protected routes use the 'admin' guard — see config/auth.php in the README.
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('session', [AuthController::class, 'sessionLogin'])->name('session');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('sessions', [SessionsController::class, 'index'])->name('sessions.index');
        Route::get('sessions/{id}', [SessionsController::class, 'show'])->name('sessions.show');
        Route::get('integrators', [IntegratorsController::class, 'index'])->name('integrators.index');
        Route::post('integrators', [IntegratorsController::class, 'store'])->name('integrators.store');
        Route::post('integrators/{integrator}/toggle', [IntegratorsController::class, 'toggle'])->name('integrators.toggle');
    });
});
