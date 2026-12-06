<?php

use App\Http\Controllers\Api\V1\Distributor\AuthController;
use App\Http\Controllers\Api\V1\Distributor\BootstrapController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/distributor')->name('api.v1.distributor.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth:sanctum', 'distributor'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::get('/bootstrap', [BootstrapController::class, 'index'])->name('bootstrap');
    });
});
