<?php

use App\Features\Approvals\Controllers\ApprovalDecisionController;
use App\Features\Approvals\Controllers\ApprovalDelegationController;
use App\Features\Approvals\Controllers\ApprovalInboxController;
use App\Features\Approvals\Controllers\ApprovalRequestController;
use App\Features\Approvals\Controllers\ApprovalWorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('approvals')->name('approvals.')->group(function () {
    Route::get('/', [ApprovalInboxController::class, 'index'])->name('index');
    Route::get('pending', [ApprovalInboxController::class, 'pending'])->name('pending');
    Route::get('history', [ApprovalInboxController::class, 'history'])->name('history');
    Route::get('create', [ApprovalRequestController::class, 'create'])->name('create');
    Route::post('/', [ApprovalRequestController::class, 'store'])->name('store');

    Route::get('workflows', [ApprovalWorkflowController::class, 'index'])->name('workflows.index');
    Route::get('workflows/create', [ApprovalWorkflowController::class, 'create'])->name('workflows.create');
    Route::post('workflows', [ApprovalWorkflowController::class, 'store'])->name('workflows.store');
    Route::get('workflows/{workflow}', [ApprovalWorkflowController::class, 'show'])->name('workflows.show');
    Route::put('workflows/{workflow}', [ApprovalWorkflowController::class, 'update'])->name('workflows.update');
    Route::post('workflows/{workflow}/publish', [ApprovalWorkflowController::class, 'publish'])->name('workflows.publish');
    Route::post('workflows/{workflow}/disable', [ApprovalWorkflowController::class, 'disable'])->name('workflows.disable');

    Route::get('delegations', [ApprovalDelegationController::class, 'index'])->name('delegations.index');
    Route::post('delegations', [ApprovalDelegationController::class, 'store'])->name('delegations.store');
    Route::delete('delegations/{delegation}', [ApprovalDelegationController::class, 'destroy'])->name('delegations.destroy');

    Route::get('{approval_request}', [ApprovalRequestController::class, 'show'])->name('show');
    Route::post('{approval_request}/approve', [ApprovalDecisionController::class, 'approve'])->name('approve');
    Route::post('{approval_request}/reject', [ApprovalDecisionController::class, 'reject'])->name('reject');
    Route::post('{approval_request}/resubmit', [ApprovalRequestController::class, 'resubmit'])->name('resubmit');
});
