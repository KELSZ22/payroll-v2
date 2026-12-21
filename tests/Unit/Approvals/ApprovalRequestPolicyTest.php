<?php

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\SystemRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('approval request policy grants follow permission, assignment, and ownership', function () {
    seedAccessControl();

    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);
    $outsider = userWithRole(SystemRole::HrOfficer->value);
    $auditor = userWithRole(SystemRole::Auditor->value);

    publishedApprovalWorkflow([
        [
            'name' => 'Manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    $approvalRequest = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Policy leave',
    ]);
    $approvalRequest->load('steps');

    expect($requester->can('viewAny', ApprovalRequest::class))->toBeTrue();
    expect($requester->can('create', ApprovalRequest::class))->toBeTrue();
    expect($requester->can('view', $approvalRequest))->toBeTrue();
    expect($requester->can('approve', $approvalRequest))->toBeFalse();

    expect($approver->can('view', $approvalRequest))->toBeTrue();
    expect($approver->can('approve', $approvalRequest))->toBeTrue();
    expect($approver->can('reject', $approvalRequest))->toBeTrue();

    expect($outsider->can('approve', $approvalRequest))->toBeFalse();
    expect($auditor->can('create', ApprovalRequest::class))->toBeFalse();
    expect($auditor->can('approve', $approvalRequest))->toBeFalse();
});
