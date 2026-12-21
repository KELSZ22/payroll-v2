<?php

use App\Features\Departments\Controllers\DepartmentArchiveController;
use App\Features\Departments\Controllers\DepartmentBudgetController;
use App\Features\Departments\Controllers\DepartmentController;
use App\Features\Departments\Controllers\DepartmentManagerController;
use App\Features\Departments\Controllers\DepartmentMemberController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('departments')->name('departments.')->group(function () {
    Route::get('/', [DepartmentController::class, 'index'])->name('index');
    Route::get('create', [DepartmentController::class, 'create'])->name('create');
    Route::post('/', [DepartmentController::class, 'store'])->name('store');
    Route::get('{department}', [DepartmentController::class, 'show'])->name('show');
    Route::get('{department}/edit', [DepartmentController::class, 'edit'])->name('edit');
    Route::put('{department}', [DepartmentController::class, 'update'])->name('update');

    Route::post('{department}/archive', [DepartmentArchiveController::class, 'store'])->name('archive');
    Route::delete('{department}/archive', [DepartmentArchiveController::class, 'destroy'])->name('restore');

    Route::post('{department}/managers', [DepartmentManagerController::class, 'store'])->name('managers.store');
    Route::delete('{department}/managers/{manager}', [DepartmentManagerController::class, 'destroy'])
        ->scopeBindings()
        ->name('managers.destroy');

    Route::post('{department}/members', [DepartmentMemberController::class, 'store'])->name('members.store');
    Route::delete('{department}/members/{assignment}', [DepartmentMemberController::class, 'destroy'])
        ->scopeBindings()
        ->name('members.destroy');
    Route::post('{department}/transfers', [DepartmentMemberController::class, 'transfer'])->name('transfers.store');

    Route::post('{department}/budgets', [DepartmentBudgetController::class, 'store'])->name('budgets.store');
});
