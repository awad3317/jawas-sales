<?php

use App\Http\Controllers\Api\V1\Admin\AdminAuditLogController;
use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\AdminBootstrapController;
use App\Http\Controllers\Api\V1\Admin\AdminCurrencyController;
use App\Http\Controllers\Api\V1\Admin\AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\AdminCycleController;
use App\Http\Controllers\Api\V1\Admin\AdminDistributorController;
use App\Http\Controllers\Api\V1\Admin\AdminProductController;
use App\Http\Controllers\Api\V1\Admin\AdminRegionController;
use App\Http\Controllers\Api\V1\Admin\AdminSyncController;
use App\Http\Controllers\Api\V1\Admin\AdminTransactionController;
use App\Http\Controllers\Api\V1\Distributor\AuthController;
use App\Http\Controllers\Api\V1\Distributor\BootstrapController;
use App\Http\Controllers\Api\V1\Distributor\CustodyController;
use App\Http\Controllers\Api\V1\Distributor\CustomerController;
use App\Http\Controllers\Api\V1\Distributor\InvoiceController;
use App\Http\Controllers\Api\V1\Distributor\PaymentController;
use App\Http\Controllers\Api\V1\Distributor\SalesReturnController;
use App\Http\Controllers\Api\V1\Distributor\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/distributor')->name('api.v1.distributor.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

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
        Route::get('/custodies/{custody}/photo', [CustodyController::class, 'photo'])->name('custodies.photo');

        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/print', [InvoiceController::class, 'recordPrint'])->name('invoices.print');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('/payments/{payment}/print', [PaymentController::class, 'recordPrint'])->name('payments.print');

        Route::get('/customers/{customer}/returnable-invoices', [SalesReturnController::class, 'returnableInvoices'])->name('customers.returnable-invoices');
        Route::get('/returns', [SalesReturnController::class, 'index'])->name('returns.index');
        Route::post('/returns', [SalesReturnController::class, 'store'])->name('returns.store');
        Route::get('/returns/{salesReturn}', [SalesReturnController::class, 'show'])->name('returns.show');

        Route::post('/sync', [SyncController::class, 'store'])->middleware('throttle:sync')->name('sync.store');
    });
});

Route::prefix('v1/admin')->name('api.v1.admin.')->group(function (): void {
    Route::post('/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware(['auth:sanctum', 'admin'])->group(function (): void {
        Route::get('/auth/me', [AdminAuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AdminAuthController::class, 'logout'])->name('auth.logout');
        Route::get('/bootstrap', [AdminBootstrapController::class, 'index'])->name('bootstrap');
        Route::get('/dashboard', [AdminBootstrapController::class, 'dashboard'])->name('dashboard');

        Route::get('/regions', [AdminRegionController::class, 'index'])->name('regions.index');
        Route::post('/regions', [AdminRegionController::class, 'store'])->name('regions.store');
        Route::put('/regions/{region}', [AdminRegionController::class, 'update'])->name('regions.update');
        Route::patch('/regions/{region}/toggle', [AdminRegionController::class, 'toggle'])->name('regions.toggle');

        Route::get('/distributors', [AdminDistributorController::class, 'index'])->name('distributors.index');
        Route::post('/distributors', [AdminDistributorController::class, 'store'])->name('distributors.store');
        Route::get('/distributors/{distributor}', [AdminDistributorController::class, 'profile'])->name('distributors.show');
        Route::get('/distributors/{distributor}/profile', [AdminDistributorController::class, 'profile'])->name('distributors.profile');
        Route::put('/distributors/{distributor}', [AdminDistributorController::class, 'update'])->name('distributors.update');
        Route::patch('/distributors/{distributor}/toggle', [AdminDistributorController::class, 'toggle'])->name('distributors.toggle');
        Route::put('/distributors/{distributor}/regions', [AdminDistributorController::class, 'assignRegions'])->name('distributors.regions');
        Route::post('/distributors/{distributor}/reset-device', [AdminDistributorController::class, 'resetDevice'])->name('distributors.reset-device');
        Route::post('/distributors/{distributor}/clearances', [AdminDistributorController::class, 'storeClearance'])->name('distributors.clearances.store');
        Route::delete('/distributors/{distributor}/clearances/{clearance}', [AdminDistributorController::class, 'destroyClearance'])->name('distributors.clearances.destroy');

        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/toggle', [AdminProductController::class, 'toggle'])->name('products.toggle');

        Route::get('/currencies', [AdminCurrencyController::class, 'index'])->name('currencies.index');
        Route::put('/currencies/{currency}', [AdminCurrencyController::class, 'update'])->name('currencies.update');

        Route::get('/cycles', [AdminCycleController::class, 'index'])->name('cycles.index');
        Route::post('/cycles/open', [AdminCycleController::class, 'open'])->name('cycles.open');
        Route::get('/cycles/{cycle}', [AdminCycleController::class, 'show'])->name('cycles.show');
        Route::post('/cycles/{cycle}/close', [AdminCycleController::class, 'close'])->name('cycles.close');
        Route::get('/custodies/{custody}/photo', [AdminCycleController::class, 'custodyPhoto'])->name('custodies.photo');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{customer}/toggle', [AdminCustomerController::class, 'toggle'])->name('customers.toggle');
        Route::get('/customers/{customer}/statement', [AdminCustomerController::class, 'statement'])->name('customers.statement');
        Route::post('/customers/{customer}/accounts', [AdminCustomerController::class, 'openAccount'])->name('customers.accounts.store');
        Route::post('/customers/{customer}/office-payment', [AdminCustomerController::class, 'officePayment'])->name('customers.office-payment');

        Route::get('/invoices', [AdminTransactionController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [AdminTransactionController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/payments', [AdminTransactionController::class, 'payments'])->name('payments.index');
        Route::get('/payments/{payment}', [AdminTransactionController::class, 'showPayment'])->name('payments.show');

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

        Route::post('/sync', [AdminSyncController::class, 'store'])->middleware('throttle:sync')->name('sync.store');
    });
});
