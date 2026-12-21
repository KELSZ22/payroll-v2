<?php

use App\Features\AccessControl\Controllers\AccessControlDashboardController;
use App\Features\AccessControl\Controllers\AccessScopeController;
use App\Features\AccessControl\Controllers\PermissionMatrixController;
use App\Features\AccessControl\Controllers\RoleAssignmentController;
use App\Features\AccessControl\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('settings/access-control')->name('access-control.')->group(function () {
    Route::get('/', AccessControlDashboardController::class)->name('index');

    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');

    Route::get('permissions', PermissionMatrixController::class)->name('permissions.index');

    Route::get('assignments', [RoleAssignmentController::class, 'index'])->name('assignments.index');
    Route::put('assignments/{user}', [RoleAssignmentController::class, 'update'])->name('assignments.update');

    Route::get('scopes', [AccessScopeController::class, 'index'])->name('scopes.index');
    Route::post('scopes', [AccessScopeController::class, 'store'])->name('scopes.store');
    Route::put('scopes/{access_scope_assignment}', [AccessScopeController::class, 'update'])->name('scopes.update');
    Route::delete('scopes/{access_scope_assignment}', [AccessScopeController::class, 'destroy'])->name('scopes.destroy');
});
