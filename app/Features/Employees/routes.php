<?php

use App\Features\Employees\Controllers\EmployeeArchiveController;
use App\Features\Employees\Controllers\EmployeeAssignmentController;
use App\Features\Employees\Controllers\EmployeeController;
use App\Features\Employees\Controllers\EmployeeTransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('employees')->name('employees.')->group(function (): void {
    Route::get('/', [EmployeeController::class, 'index'])->name('index');
    Route::get('create', [EmployeeController::class, 'create'])->name('create');
    Route::post('/', [EmployeeController::class, 'store'])->name('store');
    Route::get('{employee}', [EmployeeController::class, 'show'])->name('show');
    Route::get('{employee}/edit', [EmployeeController::class, 'edit'])->name('edit');
    Route::put('{employee}', [EmployeeController::class, 'update'])->name('update');
    Route::post('{employee}/archive', [EmployeeArchiveController::class, 'store'])->name('archive');
    Route::delete('{employee}/archive', [EmployeeArchiveController::class, 'destroy'])->name('restore');
    Route::post('{employee}/assignments', [EmployeeAssignmentController::class, 'store'])->name('assignments.store');
    Route::post('{employee}/transfers', [EmployeeTransferController::class, 'store'])->name('transfers.store');
});
