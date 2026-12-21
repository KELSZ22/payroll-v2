<?php

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalVersionStatus;
use App\Shared\Enums\SystemRole;

test('system administrators can create and publish a workflow', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);

    $this->actingAs($admin)
        ->post(route('approvals.workflows.store'), [
            'name' => 'Overtime approval',
            'code' => 'OT-DEFAULT',
            'request_type' => ApprovalRequestType::Overtime->value,
            'prevent_self_approval' => true,
            'steps' => [
                [
                    'name' => 'Manager review',
                    'completion_rule' => ApprovalCompletionRule::Any->value,
                    'required_permission' => 'approvals.approve',
                    'approvers' => [
                        [
                            'approver_type' => 'user',
                            'user_id' => $approver->id,
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect();

    $workflow = ApprovalWorkflow::query()->where('code', 'OT-DEFAULT')->first();

    expect($workflow)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('approvals.workflows.publish', $workflow))
        ->assertRedirect(route('approvals.workflows.show', $workflow));

    expect($workflow?->fresh()->publishedVersion?->status)->toBe(ApprovalVersionStatus::Published);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'approval.workflow.published',
        'actor_id' => $admin->id,
    ]);
});

test('publishing a new version does not change in-progress requests', function () {
    seedAccessControl();

    $admin = userWithRole(SystemRole::SystemAdministrator->value);
    $requester = userWithRole(SystemRole::Employee->value);
    $approver = userWithRole(SystemRole::DepartmentManager->value);

    $workflow = publishedApprovalWorkflow([
        [
            'name' => 'Original manager review',
            'approvers' => [['user_id' => $approver->id]],
        ],
    ]);

    $request = app(ApprovalEngine::class)->submit($requester, [
        'request_type' => ApprovalRequestType::Leave->value,
        'title' => 'Versioned leave',
    ]);

    $this->actingAs($admin)
        ->put(route('approvals.workflows.update', $workflow), [
            'name' => $workflow->name,
            'prevent_self_approval' => true,
            'steps' => [
                [
                    'name' => 'Replacement review',
                    'completion_rule' => ApprovalCompletionRule::Any->value,
                    'required_permission' => 'approvals.approve',
                    'approvers' => [
                        [
                            'approver_type' => 'user',
                            'user_id' => $approver->id,
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('approvals.workflows.publish', $workflow))
        ->assertRedirect();

    $request->refresh();

    expect($request->workflowVersion->version)->toBe(1);
    expect($request->steps()->first()?->name)->toBe('Original manager review');
    expect($workflow->fresh()->publishedVersion?->version)->toBe(2);
    expect(ApprovalRequest::query()->find($request->id)?->workflow_snapshot['version'] ?? null)->toBe(1);
});
