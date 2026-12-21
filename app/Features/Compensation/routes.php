<?php

use App\Features\Compensation\Controllers\CompensationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('compensation')->name('compensation.')->group(function (): void {
    Route::get('/', [CompensationController::class, 'index'])->name('index');
    Route::post('/', [CompensationController::class, 'store'])->name('store');
    Route::put('{compensationRate}', [CompensationController::class, 'update'])->name('update');
    Route::post('{compensationRate}/approve', [CompensationController::class, 'approve'])->name('approve');
});
