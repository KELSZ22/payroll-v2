<?php

use App\Features\Analytics\Controllers\PayrollAnomalyController;
use App\Features\Analytics\Controllers\PayrollInsightController;
use App\Features\Analytics\Controllers\WorkforceScenarioController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('analytics')->name('analytics.')->group(function (): void {
    Route::get('payroll', [PayrollInsightController::class, 'index'])->name('index');
    Route::get('time-machine', [PayrollInsightController::class, 'timeline'])->name('timeline');
    Route::get('payroll/{payrollRun}/history', [PayrollInsightController::class, 'replay'])->name('replay');
    Route::get('workforce', [WorkforceScenarioController::class, 'index'])->name('workforce');
    Route::post('scenarios', [WorkforceScenarioController::class, 'store'])->name('scenarios.store');
    Route::get('scenarios/{scenario}', [WorkforceScenarioController::class, 'show'])->name('scenarios.show');
    Route::get('payroll/{payrollRun}/anomalies', [PayrollAnomalyController::class, 'index'])->name('anomalies.index');
    Route::post('payroll/{payrollRun}/anomalies', [PayrollAnomalyController::class, 'store'])->name('anomalies.store');
    Route::post('anomalies/{scan}/reviews', [PayrollAnomalyController::class, 'review'])->name('anomalies.review');
});
