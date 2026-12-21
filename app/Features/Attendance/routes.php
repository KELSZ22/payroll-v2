<?php

use App\Features\Attendance\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('attendance')->name('attendance.')->group(function (): void {
    Route::get('/', [AttendanceController::class, 'index'])->name('index');
    Route::post('/', [AttendanceController::class, 'store'])->name('store');
    Route::put('{attendanceEntry}', [AttendanceController::class, 'update'])->name('update');
    Route::post('{attendanceEntry}/approve', [AttendanceController::class, 'approve'])->name('approve');
});
