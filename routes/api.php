<?php

use App\Http\Controllers\Api\V1\Distributor\AuthController;
use App\Http\Controllers\Api\V1\Distributor\BootstrapController;
use App\Http\Controllers\Api\V1\Distributor\CustodyController;
use App\Http\Controllers\Api\V1\Distributor\CustomerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/distributor')->name('api.v1.distributor.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth:sanctum', 'distributor'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::get('/bootstrap', [BootstrapController::class, 'index'])->name('bootstrap');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');

        Route::get('/custodies', [CustodyController::class, 'index'])->name('custodies.index');
        Route::post('/custodies', [CustodyController::class, 'store'])->name('custodies.store');
    });
});
