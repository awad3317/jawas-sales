<?php

use App\Http\Controllers\Api\V1\Distributor\AuthController;
use App\Http\Controllers\Api\V1\Distributor\BootstrapController;
use App\Http\Controllers\Api\V1\Distributor\CustodyController;
use App\Http\Controllers\Api\V1\Distributor\CustomerController;
use App\Http\Controllers\Api\V1\Distributor\InvoiceController;
use App\Http\Controllers\Api\V1\Distributor\PaymentController;
use App\Http\Controllers\Api\V1\Distributor\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/distributor')->name('api.v1.distributor.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::middleware(['auth:sanctum', 'distributor'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::get('/bootstrap', [BootstrapController::class, 'index'])->name('bootstrap');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement'])->name('customers.statement');

        Route::get('/custodies', [CustodyController::class, 'index'])->name('custodies.index');
        Route::post('/custodies', [CustodyController::class, 'store'])->name('custodies.store');

        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/print', [InvoiceController::class, 'recordPrint'])->name('invoices.print');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('/payments/{payment}/print', [PaymentController::class, 'recordPrint'])->name('payments.print');

        Route::post('/sync', [SyncController::class, 'store'])->name('sync.store');
    });
});
