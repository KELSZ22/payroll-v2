<?php

use App\Features\Payroll\Controllers\PayrollRunController;
use App\Features\Payroll\Controllers\PayslipController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('payslips', [PayslipController::class, 'index'])->name('payslips.index');
    Route::get('payslips/{payrollEntry}', [PayslipController::class, 'show'])->name('payslips.show');
    Route::prefix('payroll')->name('payroll.')->group(function (): void {
        Route::get('/', [PayrollRunController::class, 'index'])->name('index');
        Route::post('/', [PayrollRunController::class, 'store'])->name('store');
        Route::get('{payrollRun}', [PayrollRunController::class, 'show'])->name('show');
        Route::post('{payrollRun}/adjustments', [PayrollRunController::class, 'adjustment'])->name('adjustment');
        Route::delete('{payrollRun}/adjustments/{adjustment}', [PayrollRunController::class, 'removeAdjustment'])->name('remove-adjustment');
        Route::post('{payrollRun}/calculate', [PayrollRunController::class, 'calculate'])->name('calculate');
        Route::post('{payrollRun}/submit', [PayrollRunController::class, 'submit'])->name('submit');
        Route::post('{payrollRun}/finalize', [PayrollRunController::class, 'finalize'])->name('finalize');
        Route::post('{payrollRun}/release', [PayrollRunController::class, 'release'])->name('release');
        Route::post('{payrollRun}/cancel', [PayrollRunController::class, 'cancel'])->name('cancel');
    });
});
