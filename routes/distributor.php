<?php

use App\Http\Controllers\Distributor\DistributorUiController;
use Illuminate\Support\Facades\Route;

Route::prefix('app')->name('distributor.')->group(function (): void {
    Route::get('/login', [DistributorUiController::class, 'login'])->name('login');
    Route::get('/', [DistributorUiController::class, 'home'])->name('home');
    Route::get('/statement/{store?}', [DistributorUiController::class, 'statement'])->name('statement');
    Route::get('/pos', [DistributorUiController::class, 'pos'])->name('pos');
    Route::get('/custody', [DistributorUiController::class, 'custody'])->name('custody');
    Route::get('/inventory', [DistributorUiController::class, 'inventory'])->name('inventory');
});
