<?php

use App\Http\Controllers\Admin\AdminPwaController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminPwaController::class, 'index'])->name('app');
    Route::get('/manifest.json', [AdminPwaController::class, 'manifest'])->name('manifest');
    Route::get('/sw.js', [AdminPwaController::class, 'serviceWorker'])->name('sw');
});
